<?php
/**
 * AI Auditor Assistant - Module 10: AI Integration
 * AI-powered vulnerability explanations, executive summaries, and recommendations
 */

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireAnyRole(['admin', 'auditor']);

$showSidebar = true;
$pageTitle = 'AI Auditor Assistant';
$auditId = get('audit');

// AI Helper Class
class AIAssistant {
    private string $provider;
    private string $apiKey;
    private string $model;
    private array $apiUrls;

    public function __construct() {
        $config = require __DIR__ . '/../../config/app.php';
        $this->provider = $config['ai_provider'];
        $this->apiKey = $config['ai_api_key'];
        $this->model = $config['ai_model'];
        $this->apiUrls = $config['ai_api_urls'];
    }

    public function isConfigured(): bool {
        return !empty($this->apiKey);
    }

    public function getProvider(): string {
        return $this->provider;
    }

    public function chat(array $messages): array {
        if (!$this->isConfigured()) {
            return ['error' => 'AI API key not configured. Please set AI_API_KEY environment variable.'];
        }

        $result = [];
        
        if ($this->provider === 'gemini') {
            $result = $this->chatGemini($messages);
        } elseif ($this->provider === 'grok') {
            $result = $this->chatGrok($messages);
        } else {
            $result = $this->chatOpenAI($messages);
        }
        
        return $result;
    }

    private function chatOpenAI(array $messages): array {
        $data = [
            'model' => $this->model,
            'messages' => $messages,
            'max_tokens' => 1500,
            'temperature' => 0.7,
        ];

        $ch = curl_init($this->apiUrls['openai']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return ['error' => 'OpenAI API request failed with status ' . $httpCode];
        }

        return json_decode($response, true);
    }

    private function chatGemini(array $messages): array {
        // Convert messages to Gemini format
        $prompt = '';
        foreach ($messages as $msg) {
            if ($msg['role'] === 'system') {
                $prompt .= $msg['content'] . "\n\n";
            } elseif ($msg['role'] === 'user') {
                $prompt .= $msg['content'];
            }
        }

        $url = $this->apiUrls['gemini'] . $this->model . ':generateContent?key=' . $this->apiKey;
        
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'maxOutputTokens' => 1500,
                'temperature' => 0.7,
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return ['error' => 'Gemini API request failed with status ' . $httpCode];
        }

        $result = json_decode($response, true);
        
        // Convert Gemini response to OpenAI-like format
        if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            return [
                'choices' => [
                    [
                        'message' => [
                            'content' => $result['candidates'][0]['content']['parts'][0]['text']
                        ]
                    ]
                ],
                'usage' => ['total_tokens' => 0]
            ];
        }
        
        return ['error' => 'Failed to parse Gemini response'];
    }

    private function chatGrok(array $messages): array {
        // Grok uses OpenAI-compatible API
        $data = [
            'model' => $this->model,
            'messages' => $messages,
            'max_tokens' => 1500,
            'temperature' => 0.7,
        ];

        $ch = curl_init($this->apiUrls['grok']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return ['error' => 'Grok API request failed with status ' . $httpCode];
        }

        return json_decode($response, true);
    }

    public function logRequest(int $auditSessionId, string $requestType, string $prompt, string $response, int $tokens): void {
        try {
            $db = getDB();
            $stmt = $db->prepare('
                INSERT INTO ai_logs (audit_session_id, request_type, prompt_text, response_text, tokens_used)
                VALUES (?, ?, ?, ?, ?)
            ');
            $stmt->execute([$auditSessionId, $requestType, substr($prompt, 0, 65535), substr($response, 0, 65535), $tokens]);
        } catch (PDOException $e) {
            // Log silently
        }
    }
}

$ai = new AIAssistant();
$config = require __DIR__ . '/../../config/app.php';

// Handle AI requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = post('csrf_token');

    if (verifyCSRFToken($csrfToken)) {
        $action = post('action');
        $auditSessionId = (int)post('audit_session_id');

        try {
            $db = getDB();

            // AI Chat - Free conversation about audit
            if ($action === 'chat') {
                $message = trim(post('message'));
                $chatHistory = post('chat_history', []);

                if (!empty($message)) {
                    // Get audit context
                    $stmt = $db->prepare('SELECT a.*, o.name as org_name, o.business_sector, o.system_type, o.exposure_level FROM audit_sessions a JOIN organizations o ON a.organization_id = o.id WHERE a.id = ?');
                    $stmt->execute([$auditSessionId]);
                    $audit = $stmt->fetch();

                    // Get compliance summary
                    $stmt = $db->prepare('
                        SELECT
                            SUM(CASE WHEN compliance_status = "compliant" THEN 1 ELSE 0 END) as compliant,
                            SUM(CASE WHEN compliance_status = "non_compliant" THEN 1 ELSE 0 END) as non_compliant,
                            COUNT(*) as total
                        FROM audit_results WHERE audit_session_id = ?
                    ');
                    $stmt->execute([$auditSessionId]);
                    $compliance = $stmt->fetch();
                    $compliancePct = $compliance['total'] > 0 ? ($compliance['compliant'] / $compliance['total']) * 100 : 0;

                    // Get findings
                    $stmt = $db->prepare('SELECT id, finding_title, severity, issue_description, risk_description FROM findings WHERE audit_session_id = ? ORDER BY severity, created_at DESC');
                    $stmt->execute([$auditSessionId]);
                    $findings = $stmt->fetchAll();

                    // Get vulnerabilities from assets in this organization
                    $stmt = $db->prepare('
                        SELECT DISTINCT v.vuln_name, v.category, v.description
                        FROM asset_vulnerabilities av
                        JOIN vulnerabilities v ON av.vulnerability_id = v.id
                        JOIN assets a ON av.asset_id = a.id
                        WHERE a.organization_id = ? AND av.status = "identified"
                        LIMIT 20
                    ');
                    $stmt->execute([$audit['organization_id']]);
                    $vulnerabilities = $stmt->fetchAll();

                    // Build rich system context
                    $systemContext = "You are an AI cybersecurity audit assistant. You are helping an auditor with their audit session.\n\n";
                    $systemContext .= "AUDIT CONTEXT:\n";
                    $systemContext .= "- Organization: " . ($audit['org_name'] ?? 'N/A') . "\n";
                    $systemContext .= "- Business Sector: " . ($audit['business_sector'] ?? 'N/A') . "\n";
                    $systemContext .= "- System Type: " . ($audit['system_type'] ?? 'N/A') . "\n";
                    $systemContext .= "- Exposure Level: " . ($audit['exposure_level'] ?? 'N/A') . "\n";
                    $systemContext .= "- Compliance Score: " . number_format($compliancePct, 1) . "%\n";
                    $systemContext .= "- Compliant Controls: " . $compliance['compliant'] . " / " . $compliance['total'] . "\n\n";
                    
                    if (!empty($findings)) {
                        $systemContext .= "AUDIT FINDINGS (" . count($findings) . " total):\n";
                        foreach ($findings as $f) {
                            $systemContext .= "- [" . strtoupper($f['severity']) . "] " . $f['finding_title'] . "\n";
                        }
                        $systemContext .= "\n";
                    }
                    
                    if (!empty($vulnerabilities)) {
                        $systemContext .= "IDENTIFIED VULNERABILITIES:\n";
                        foreach ($vulnerabilities as $v) {
                            $systemContext .= "- " . $v['vuln_name'] . " (" . $v['category'] . ")\n";
                        }
                        $systemContext .= "\n";
                    }
                    
                    $systemContext .= "Provide helpful, accurate, and professional cybersecurity audit guidance. When user asks about specific findings or vulnerabilities, reference the actual data from their audit. If you don't know something, admit it. Always prioritize security best practices.";

                    // Build messages array
                    $messages = [['role' => 'system', 'content' => $systemContext]];
                    
                    // Add chat history (last 10 messages for context)
                    if (is_array($chatHistory) && !empty($chatHistory)) {
                        foreach (array_slice($chatHistory, -10) as $msg) {
                            $messages[] = $msg;
                        }
                    }
                    
                    // Add current user message
                    $messages[] = ['role' => 'user', 'content' => $message];

                    // Call AI
                    $result = $ai->chat($messages);

                    if (isset($result['choices'][0]['message']['content'])) {
                        $response = $result['choices'][0]['message']['content'];
                        $tokens = $result['usage']['total_tokens'] ?? 0;
                        
                        // Save chat to session for display
                        if (!isset($_SESSION['ai_chat_history'][$auditSessionId])) {
                            $_SESSION['ai_chat_history'][$auditSessionId] = [];
                        }
                        $_SESSION['ai_chat_history'][$auditSessionId][] = ['role' => 'user', 'content' => $message];
                        $_SESSION['ai_chat_history'][$auditSessionId][] = ['role' => 'assistant', 'content' => $response];
                        
                        // Keep only last 20 messages in session
                        $_SESSION['ai_chat_history'][$auditSessionId] = array_slice($_SESSION['ai_chat_history'][$auditSessionId], -20);
                        
                        // Log to database
                        $ai->logRequest($auditSessionId, 'chat', $message, $response, $tokens);
                        
                        echo json_encode(['success' => true, 'response' => $response]);
                        exit;
                    } else {
                        echo json_encode(['error' => $result['error'] ?? 'Failed to get AI response']);
                        exit;
                    }
                }
                
                echo json_encode(['error' => 'Empty message']);
                exit;
            }

            // Clear chat history
            if ($action === 'clear_chat') {
                unset($_SESSION['ai_chat_history'][$auditSessionId]);
                echo json_encode(['success' => true]);
                exit;
            }
            
            if ($action === 'explain_vulnerability') {
                $vulnId = (int)post('vulnerability_id');
                
                $stmt = $db->prepare('SELECT * FROM vulnerabilities WHERE id = ?');
                $stmt->execute([$vulnId]);
                $vuln = $stmt->fetch();
                
                if ($vuln) {
                    $prompt = "Explain the following cybersecurity vulnerability in simple, non-technical language that business executives can understand:\n\n"
                            . "Vulnerability: {$vuln['vuln_name']}\n"
                            . "Description: {$vuln['description']}\n\n"
                            . "Please provide:\n"
                            . "1. What this vulnerability means in simple terms\n"
                            . "2. Why it matters to the business\n"
                            . "3. A real-world analogy to help understand the risk\n"
                            . "4. Basic steps to fix it";
                    
                    $result = $ai->chat([
                        ['role' => 'system', 'content' => 'You are a cybersecurity expert assistant helping explain technical vulnerabilities to non-technical business stakeholders.'],
                        ['role' => 'user', 'content' => $prompt],
                    ]);
                    
                    if (isset($result['choices'][0]['message']['content'])) {
                        $response = $result['choices'][0]['message']['content'];
                        $tokens = $result['usage']['total_tokens'] ?? 0;
                        $ai->logRequest($auditSessionId, 'vulnerability_explainer', $prompt, $response, $tokens);
                        setFlash('success', 'AI explanation generated!');
                        $_SESSION['ai_explanation'] = $response;
                    } else {
                        setFlash('error', $result['error'] ?? 'Failed to get AI response.');
                    }
                }
                
                redirect('/modules/ai/index.php?audit=' . $auditSessionId);
            }
            
            elseif ($action === 'generate_executive_summary') {
                // Gather audit data
                $stmt = $db->prepare('SELECT * FROM audit_sessions WHERE id = ?');
                $stmt->execute([$auditSessionId]);
                $audit = $stmt->fetch();
                
                $stmt = $db->prepare('SELECT o.*, a.exposure_level FROM organizations o JOIN audit_sessions a ON o.id = a.organization_id WHERE a.id = ?');
                $stmt->execute([$auditSessionId]);
                $org = $stmt->fetch();
                
                $stmt = $db->prepare('
                    SELECT compliance_status, COUNT(*) as count FROM audit_results 
                    WHERE audit_session_id = ? GROUP BY compliance_status
                ');
                $stmt->execute([$auditSessionId]);
                $compliance = $stmt->fetchAll();
                
                $stmt = $db->prepare('
                    SELECT f.severity, COUNT(*) as count FROM findings f 
                    WHERE f.audit_session_id = ? GROUP BY f.severity
                ');
                $stmt->execute([$auditSessionId]);
                $findings = $stmt->fetchAll();
                
                $complianceData = json_encode($compliance);
                $findingsData = json_encode($findings);
                
                $prompt = "Generate an executive summary for a cybersecurity audit with the following details:\n\n"
                        . "Organization: {$org['name']}\n"
                        . "Business Sector: {$org['business_sector']}\n"
                        . "System Type: {$org['system_type']}\n"
                        . "Exposure Level: {$org['exposure_level']}\n"
                        . "Audit Session: {$audit['session_name']}\n"
                        . "Compliance Results: {$complianceData}\n"
                        . "Findings by Severity: {$findingsData}\n\n"
                        . "Please write a professional executive summary (3-4 paragraphs) that includes:\n"
                        . "1. Overview of the audit scope and methodology\n"
                        . "2. Key findings and overall security posture\n"
                        . "3. Critical areas requiring immediate attention\n"
                        . "4. General recommendations for improvement";
                
                $result = $ai->chat([
                    ['role' => 'system', 'content' => 'You are a professional cybersecurity audit report writer. Write clear, concise executive summaries for audit reports.'],
                    ['role' => 'user', 'content' => $prompt],
                ]);
                
                if (isset($result['choices'][0]['message']['content'])) {
                    $response = $result['choices'][0]['message']['content'];
                    $tokens = $result['usage']['total_tokens'] ?? 0;
                    $ai->logRequest($auditSessionId, 'executive_summary', $prompt, $response, $tokens);
                    setFlash('success', 'Executive summary generated!');
                    $_SESSION['ai_executive_summary'] = $response;
                } else {
                    setFlash('error', $result['error'] ?? 'Failed to get AI response.');
                }
                
                redirect('/modules/ai/index.php?audit=' . $auditSessionId . '#summary');
            }
            
            elseif ($action === 'generate_conclusion') {
                $stmt = $db->prepare('
                    SELECT 
                        SUM(CASE WHEN compliance_status = "compliant" THEN 1 ELSE 0 END) as compliant,
                        SUM(CASE WHEN compliance_status = "non_compliant" THEN 1 ELSE 0 END) as non_compliant,
                        COUNT(*) as total
                    FROM audit_results WHERE audit_session_id = ?
                ');
                $stmt->execute([$auditSessionId]);
                $compliance = $stmt->fetch();
                
                $compliancePct = $compliance['total'] > 0 ? ($compliance['compliant'] / $compliance['total']) * 100 : 0;
                
                $stmt = $db->prepare('
                    SELECT COUNT(*) as count FROM findings f
                    JOIN audit_sessions a ON f.audit_session_id = a.id
                    WHERE a.id = ? AND f.severity IN ("critical", "high")
                ');
                $stmt->execute([$auditSessionId]);
                $highRisks = $stmt->fetch()['count'];
                
                $prompt = "Generate a final audit conclusion based on these results:\n"
                        . "- Compliance Percentage: " . number_format($compliancePct, 1) . "%\n"
                        . "- Compliant Controls: {$compliance['compliant']} / {$compliance['total']}\n"
                        . "- Non-Compliant Controls: {$compliance['non_compliant']}\n"
                        . "- Critical/High Risk Findings: {$highRisks}\n\n"
                        . "Provide a formal audit opinion using one of these conclusions:\n"
                        . "- SECURE (if compliance >= 85% and no critical/high risks)\n"
                        . "- ACCEPTABLE RISK (if compliance 60-84%)\n"
                        . "- NEEDS IMMEDIATE ACTION (if compliance < 60% or critical/high risks exist)\n\n"
                        . "Write a professional conclusion paragraph explaining the opinion.";
                
                $result = $ai->chat([
                    ['role' => 'system', 'content' => 'You are a senior cybersecurity auditor providing formal audit opinions.'],
                    ['role' => 'user', 'content' => $prompt],
                ]);
                
                if (isset($result['choices'][0]['message']['content'])) {
                    $response = $result['choices'][0]['message']['content'];
                    $tokens = $result['usage']['total_tokens'] ?? 0;
                    $ai->logRequest($auditSessionId, 'audit_conclusion', $prompt, $response, $tokens);
                    setFlash('success', 'Audit conclusion generated!');
                    $_SESSION['ai_conclusion'] = $response;
                    
                    // Determine opinion
                    if ($compliancePct >= 85 && $highRisks === 0) {
                        $_SESSION['ai_opinion'] = 'secure';
                    } elseif ($compliancePct >= 60) {
                        $_SESSION['ai_opinion'] = 'acceptable_risk';
                    } else {
                        $_SESSION['ai_opinion'] = 'needs_immediate_action';
                    }
                } else {
                    setFlash('error', $result['error'] ?? 'Failed to get AI response.');
                }
                
                redirect('/modules/ai/index.php?audit=' . $auditSessionId . '#conclusion');
            }
            
            elseif ($action === 'get_recommendations') {
                $findingId = (int)post('finding_id');
                
                $stmt = $db->prepare('
                    SELECT f.*, v.description as vuln_desc, v.suggested_control
                    FROM findings f
                    LEFT JOIN vulnerabilities v ON f.finding_title LIKE CONCAT("%", v.vuln_name, "%")
                    WHERE f.id = ?
                ');
                $stmt->execute([$findingId]);
                $finding = $stmt->fetch();
                
                if ($finding) {
                    $prompt = "Based on the following audit finding, provide detailed mitigation recommendations:\n\n"
                            . "Finding: {$finding['finding_title']}\n"
                            . "Issue: {$finding['issue_description']}\n"
                            . "Risk: {$finding['risk_description']}\n"
                            . ($finding['vuln_desc'] ? "Vulnerability Details: {$finding['vuln_desc']}\n" : '')
                            . ($finding['suggested_control'] ? "Suggested Control: {$finding['suggested_control']}\n" : '')
                            . "\nProvide:\n"
                            . "1. Immediate actions (short-term)\n"
                            . "2. Strategic improvements (long-term)\n"
                            . "3. Specific technical controls to implement\n"
                            . "4. Estimated effort and priority";
                    
                    $result = $ai->chat([
                        ['role' => 'system', 'content' => 'You are a cybersecurity consultant providing actionable mitigation recommendations.'],
                        ['role' => 'user', 'content' => $prompt],
                    ]);
                    
                    if (isset($result['choices'][0]['message']['content'])) {
                        $response = $result['choices'][0]['message']['content'];
                        $tokens = $result['usage']['total_tokens'] ?? 0;
                        $ai->logRequest($auditSessionId, 'mitigation_recommendation', $prompt, $response, $tokens);
                        echo json_encode(['success' => true, 'recommendation' => $response]);
                        exit;
                    }
                }
                
                echo json_encode(['error' => 'Failed to get recommendations']);
                exit;
            }
            
        } catch (PDOException $e) {
            setFlash('error', 'An error occurred.');
            redirect('/modules/ai/index.php' . ($auditId ? '?audit=' . $auditId : ''));
        }
    }
}

// Get audit sessions for selection
try {
    $db = getDB();
    $userId = getCurrentUserId();
    
    if (hasRole('admin')) {
        $stmt = $db->query('SELECT id, session_name FROM audit_sessions ORDER BY created_at DESC');
    } else {
        $stmt = $db->prepare('
            SELECT a.id, a.session_name FROM audit_sessions a
            JOIN organizations o ON a.organization_id = o.id
            JOIN organization_users ou ON o.id = ou.organization_id
            WHERE ou.user_id = ?
            ORDER BY a.created_at DESC
        ');
        $stmt->execute([$userId]);
    }
    $auditSessions = $stmt->fetchAll();
    
    // Get vulnerabilities for explanation
    $stmt = $db->query('SELECT id, vuln_name, category FROM vulnerabilities WHERE is_active = 1 ORDER BY category, vuln_name');
    $vulnerabilities = $stmt->fetchAll();
    
    // Get findings for current audit
    $findings = [];
    if ($auditId) {
        $stmt = $db->prepare('SELECT * FROM findings WHERE audit_session_id = ? ORDER BY severity, created_at DESC');
        $stmt->execute([$auditId]);
        $findings = $stmt->fetchAll();
    }
    
} catch (PDOException $e) {
    $auditSessions = [];
    $vulnerabilities = [];
    $findings = [];
}

?>

<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-800">
            <i class="fas fa-robot mr-3"></i>AI Auditor Assistant
        </h1>
        <p class="text-gray-600 mt-1">AI-powered insights for your cybersecurity audits</p>
    </div>
    
    <?php if (!$ai->isConfigured()): ?>
    <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-6">
        <i class="fas fa-exclamation-triangle mr-2"></i>
        <strong>AI Not Configured:</strong> Please set the <code>AI_API_KEY</code> environment variable to enable AI features. 
        Supported providers: OpenAI, Gemini, Grok. Set <code>AI_PROVIDER</code> to your preferred provider.
    </div>
    <?php else: ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
        <i class="fas fa-check-circle mr-2"></i>
        <strong>AI Enabled:</strong> Using <code><?= strtoupper($ai->getProvider()) ?></code> provider with model <code><?= e($config['ai_model']) ?></code>.
    </div>
    <?php endif; ?>
    
    <!-- Select Audit Session -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-xl font-semibold mb-4">Select Audit Session</h2>
        <form method="GET" class="flex gap-4">
            <select name="audit" class="flex-1 px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500">
                <option value="">Choose an audit session...</option>
                <?php foreach ($auditSessions as $as): ?>
                <option value="<?= $as['id'] ?>" <?= $auditId == $as['id'] ? 'selected' : '' ?>>
                    <?= e($as['session_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>
    </div>
    
    <?php if ($auditId): ?>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- AI Audit Q&A - Main Feature -->
        <div class="bg-white rounded-lg shadow p-6 lg:col-span-2">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">
                    <i class="fas fa-comments mr-2"></i>AI Audit Assistant
                </h3>
                <button onclick="clearChat()" class="text-sm text-gray-600 hover:text-gray-800">
                    <i class="fas fa-trash mr-1"></i>Clear Chat
                </button>
            </div>
            <p class="text-gray-600 text-sm mb-4">
                Ask anything about your audit session! The AI knows your audit context including findings, vulnerabilities, and compliance status.
            </p>
            
            <!-- Example Questions -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4">
                <p class="text-sm font-semibold text-blue-800 mb-2">
                    <i class="fas fa-lightbulb mr-2"></i>Example Questions:
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm text-blue-700">
                    <div class="flex items-start">
                        <i class="fas fa-question-circle mr-2 mt-0.5"></i>
                        <span>"What is SQL Injection and what findings do we have?"</span>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-question-circle mr-2 mt-0.5"></i>
                        <span>"Explain the impact of weak password policy in this audit"</span>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-question-circle mr-2 mt-0.5"></i>
                        <span>"What are the critical risks we need to address first?"</span>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-question-circle mr-2 mt-0.5"></i>
                        <span>"Give me recommendations for improving access control"</span>
                    </div>
                </div>
            </div>

            <!-- Chat Messages -->
            <div id="chat-messages" class="h-96 overflow-y-auto border rounded-lg p-4 bg-gray-50 mb-4">
                <?php
                $chatHistory = $_SESSION['ai_chat_history'][$auditId] ?? [];
                if (empty($chatHistory)):
                ?>
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-robot text-4xl mb-2 text-gray-300"></i>
                    <p class="font-medium">Start a conversation about your audit</p>
                    <p class="text-sm mt-1">Ask about findings, vulnerabilities, compliance, or recommendations</p>
                </div>
                <?php else: ?>
                <?php foreach ($chatHistory as $msg): ?>
                <div class="mb-4 <?= $msg['role'] === 'user' ? 'text-right' : 'text-left' ?>">
                    <div class="inline-block max-w-2xl <?= $msg['role'] === 'user' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-800' ?> rounded-lg px-4 py-2">
                        <strong><?= $msg['role'] === 'user' ? 'You' : 'AI Assistant' ?>:</strong>
                        <p class="mt-1 whitespace-pre-line"><?= nl2br(e($msg['content'])) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Chat Input -->
            <div class="flex gap-2">
                <input type="text" id="chat-input" placeholder="Ask anything about your audit..." 
                       class="flex-1 px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                       onkeypress="if(event.key === 'Enter') sendChat()" 
                       <?= !$ai->isConfigured() ? 'disabled' : '' ?>>
                <button onclick="sendChat()" 
                        class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition" 
                        <?= !$ai->isConfigured() ? 'disabled' : '' ?>>
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Chat functions
async function sendChat() {
    const input = document.getElementById('chat-input');
    const message = input.value.trim();
    
    if (!message) return;
    
    const messagesDiv = document.getElementById('chat-messages');
    
    // Add user message to UI
    messagesDiv.innerHTML += `
        <div class="mb-4 text-right">
            <div class="inline-block max-w-lg bg-blue-600 text-white rounded-lg px-4 py-2">
                <strong>You:</strong>
                <p class="mt-1 whitespace-pre-line">${message.replace(/</g, '&lt;')}</p>
            </div>
        </div>
    `;
    
    input.value = '';
    messagesDiv.scrollTop = messagesDiv.scrollHeight;
    
    // Add loading indicator
    messagesDiv.innerHTML += `
        <div id="loading-msg" class="mb-4 text-left">
            <div class="inline-block max-w-lg bg-gray-200 text-gray-800 rounded-lg px-4 py-2">
                <strong>AI Assistant:</strong>
                <p class="mt-1"><i class="fas fa-spinner fa-spin"></i> Thinking...</p>
            </div>
        </div>
    `;
    messagesDiv.scrollTop = messagesDiv.scrollHeight;
    
    const formData = new FormData();
    formData.append('csrf_token', '<?= generateCSRFToken() ?>');
    formData.append('action', 'chat');
    formData.append('audit_session_id', <?= $auditId ?>);
    formData.append('message', message);
    
    try {
        const response = await fetch('/modules/ai/index.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        // Remove loading indicator
        document.getElementById('loading-msg').remove();
        
        if (result.success) {
            messagesDiv.innerHTML += `
                <div class="mb-4 text-left">
                    <div class="inline-block max-w-lg bg-gray-200 text-gray-800 rounded-lg px-4 py-2">
                        <strong>AI Assistant:</strong>
                        <p class="mt-1 whitespace-pre-line">${result.response.replace(/</g, '&lt;')}</p>
                    </div>
                </div>
            `;
        } else {
            messagesDiv.innerHTML += `
                <div class="mb-4 text-left">
                    <div class="inline-block max-w-lg bg-red-100 text-red-800 rounded-lg px-4 py-2">
                        <p>Error: ${result.error || 'Failed to get response'}</p>
                    </div>
                </div>
            `;
        }
    } catch (e) {
        document.getElementById('loading-msg').remove();
        messagesDiv.innerHTML += `
            <div class="mb-4 text-left">
                <div class="inline-block max-w-lg bg-red-100 text-red-800 rounded-lg px-4 py-2">
                    <p>Error: ${e.message}</p>
                </div>
            </div>
        `;
    }
    
    messagesDiv.scrollTop = messagesDiv.scrollHeight;
}

async function clearChat() {
    if (!confirm('Clear chat history?')) return;
    
    const formData = new FormData();
    formData.append('csrf_token', '<?= generateCSRFToken() ?>');
    formData.append('action', 'clear_chat');
    formData.append('audit_session_id', <?= $auditId ?>);
    
    try {
        await fetch('/modules/ai/index.php', {
            method: 'POST',
            body: formData
        });
        location.reload();
    } catch (e) {
        alert('Failed to clear chat');
    }
}

// Existing function
async function getRecommendations(findingId) {
    const div = document.getElementById('rec-' + findingId);
    div.classList.remove('hidden');
    div.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating recommendations...';
    
    const formData = new FormData();
    formData.append('csrf_token', '<?= generateCSRFToken() ?>');
    formData.append('action', 'get_recommendations');
    formData.append('finding_id', findingId);
    formData.append('audit_session_id', <?= $auditId ?>);
    
    try {
        const response = await fetch('/modules/ai/index.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            div.innerHTML = '<div class="mt-2 p-3 bg-blue-50 rounded text-sm whitespace-pre-line">' + 
                result.recommendation.replace(/</g, '&lt;') + '</div>';
        } else {
            div.innerHTML = '<span class="text-red-600">Failed to get recommendations</span>';
        }
    } catch (e) {
        div.innerHTML = '<span class="text-red-600">Error: ' + e.message + '</span>';
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
