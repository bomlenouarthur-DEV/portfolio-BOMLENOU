<?php
/**
 * Script de traitement du formulaire de contact
 * Version sécurisée et professionnelle
 */

// Configuration
$config = [
    'receiving_email' => 'bomlenouarthur@gmail.com',
    'site_name' => 'Portfolio Arthur',
    'timezone' => 'Africa/Douala'
];

// Initialisation
date_default_timezone_set($config['timezone']);
header('Content-Type: application/json');

/**
 * Nettoyage des données
 */
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validation email
 */
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validation téléphone
 */
function is_valid_phone($phone) {
    // Format international Cameroun + autres
    return preg_match('/^(\+?\d{1,4}[\s-]?)?\(?\d{2,4}\)?[\s.-]?\d{3}[\s.-]?\d{3,4}$/', $phone);
}

/**
 * Envoi d'email
 */
function send_contact_email($data, $config) {
    $to = $config['receiving_email'];
    $subject = "Nouveau message portfolio: " . clean_input($data['subject']);
    
    // Construction du message
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #1387c1; color: white; padding: 20px; text-align: center; }
            .content { background: #f9f9f9; padding: 20px; }
            .field { margin-bottom: 15px; }
            .label { font-weight: bold; color: #1387c1; }
            .footer { background: #eee; padding: 15px; text-align: center; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Nouveau Message Portfolio</h2>
            </div>
            <div class='content'>
                <div class='field'>
                    <span class='label'>Nom complet:</span><br>
                    " . clean_input($data['name']) . "
                </div>
                <div class='field'>
                    <span class='label'>Email:</span><br>
                    " . clean_input($data['email']) . "
                </div>
                <div class='field'>
                    <span class='label'>Téléphone:</span><br>
                    " . (isset($data['phone']) ? clean_input($data['phone']) : 'Non fourni') . "
                </div>
                <div class='field'>
                    <span class='label'>Type de projet:</span><br>
                    " . clean_input($data['project_type']) . "
                </div>
                <div class='field'>
                    <span class='label'>Sujet:</span><br>
                    " . clean_input($data['subject']) . "
                </div>
                <div class='field'>
                    <span class='label'>Message:</span><br>
                    " . nl2br(clean_input($data['message'])) . "
                </div>
                <div class='field'>
                    <span class='label'>Newsletter:</span><br>
                    " . (isset($data['newsletter']) && $data['newsletter'] ? 'Oui' : 'Non') . "
                </div>
            </div>
            <div class='footer'>
                Message envoyé le " . date('d/m/Y à H:i') . " via le portfolio " . $config['site_name'] . "
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Headers email
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Portfolio <noreply@arthur-dev.com>" . "\r\n";
    $headers .= "Reply-To: " . clean_input($data['email']) . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    return mail($to, $subject, $message, $headers);
}

/**
 * Sauvegarde en base de données (optionnel)
 */
function save_contact_to_db($data) {
    // À implémenter si vous avez une base de données
    // Exemple avec MySQLi ou PDO
    return true; // Temporaire
}

/**
 * Log des tentatives de contact
 */
function log_contact_attempt($data, $success) {
    $log_entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'ip' => $_SERVER['REMOTE_ADDR'],
        'user_agent' => $_SERVER['HTTP_USER_AGENT'],
        'data' => $data,
        'success' => $success
    ];
    
    file_put_contents(
        'contact_logs.json', 
        json_encode($log_entry) . "\n", 
        FILE_APPEND | LOCK_EX
    );
}

// Traitement principal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    try {
        // Vérification des champs obligatoires
        $required_fields = ['name', 'email', 'subject', 'message', 'project_type'];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (!empty($missing_fields)) {
            throw new Exception('Champs obligatoires manquants: ' . implode(', ', $missing_fields));
        }
        
        // Nettoyage des données
        $clean_data = [];
        foreach ($_POST as $key => $value) {
            $clean_data[$key] = clean_input($value);
        }
        
        // Validation email
        if (!is_valid_email($clean_data['email'])) {
            throw new Exception('Adresse email invalide');
        }
        
        // Validation anti-spam (honeypot simple)
        if (!empty($_POST['website'])) {
            throw new Exception('Spam détecté');
        }
        
        // Limitation de fréquence (basique)
        session_start();
        $last_submission = $_SESSION['last_contact_submission'] ?? 0;
        if (time() - $last_submission < 60) { // 1 minute entre les envois
            throw new Exception('Veuillez patienter avant de renvoyer un message');
        }
        $_SESSION['last_contact_submission'] = time();
        
        // Envoi de l'email
        $email_sent = send_contact_email($clean_data, $config);
        
        if ($email_sent) {
            // Sauvegarde optionnelle en base
            save_contact_to_db($clean_data);
            
            $response['success'] = true;
            $response['message'] = 'Votre message a été envoyé avec succès. Je vous recontacte dans les plus brefs délais !';
            
            // Log succès
            log_contact_attempt($clean_data, true);
        } else {
            throw new Exception("Erreur lors de l'envoi de l'email. Veuillez réessayer.");
        }
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
        log_contact_attempt($_POST, false);
    }
    
    echo json_encode($response);
    exit;
} else {
    // Méthode non autorisée
    http_response_code(405);
    echo json_encode([
        'success' => false, 
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}
?>