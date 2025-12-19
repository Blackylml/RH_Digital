<?php
/**
 * Clase para envío de correos usando Gmail/Google Workspace
 * Sin dependencias externas, usa funciones nativas de PHP
 */

if (!defined('RH_SYSTEM')) {
    http_response_code(403);
    exit('Acceso denegado');
}

class Mailer {
    private $smtp_host;
    private $smtp_port;
    private $smtp_username;
    private $smtp_password;
    private $from_email;
    private $from_name;

    public function __construct() {
        $this->smtp_host = env('SMTP_HOST', 'smtp.gmail.com');
        $this->smtp_port = env('SMTP_PORT', 587);
        $this->smtp_username = env('SMTP_USERNAME');
        $this->smtp_password = env('SMTP_PASSWORD');
        $this->from_email = env('SMTP_FROM_EMAIL');
        $this->from_name = env('SMTP_FROM_NAME', 'Sistema RH');
    }

    /**
     * Enviar correo usando mail() de PHP con headers SMTP
     */
    public function send($to, $subject, $body, $isHtml = true) {
        // Headers
        $headers = [];
        $headers[] = "From: {$this->from_name} <{$this->from_email}>";
        $headers[] = "Reply-To: {$this->from_email}";
        $headers[] = "X-Mailer: PHP/" . phpversion();
        $headers[] = "MIME-Version: 1.0";

        if ($isHtml) {
            $headers[] = "Content-Type: text/html; charset=UTF-8";
        } else {
            $headers[] = "Content-Type: text/plain; charset=UTF-8";
        }

        // Configurar SMTP en php.ini temporalmente
        $originalSMTP = ini_get('SMTP');
        $originalPort = ini_get('smtp_port');

        ini_set('SMTP', $this->smtp_host);
        ini_set('smtp_port', $this->smtp_port);

        // Enviar correo
        $result = mail($to, $subject, $body, implode("\r\n", $headers));

        // Restaurar configuración original
        ini_set('SMTP', $originalSMTP);
        ini_set('smtp_port', $originalPort);

        return $result;
    }

    /**
     * Enviar correo usando socket SMTP (más confiable)
     */
    public function sendViaSocket($to, $subject, $body, $isHtml = true) {
        try {
            // Conectar al servidor SMTP
            $socket = fsockopen($this->smtp_host, $this->smtp_port, $errno, $errstr, 30);

            if (!$socket) {
                error_log("Error conectando a SMTP: $errstr ($errno)");
                return false;
            }

            // Leer respuesta inicial
            $this->readResponse($socket);

            // EHLO
            fputs($socket, "EHLO " . $_SERVER['SERVER_NAME'] . "\r\n");
            $this->readResponse($socket);

            // STARTTLS
            fputs($socket, "STARTTLS\r\n");
            $this->readResponse($socket);
            stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);

            // EHLO después de TLS
            fputs($socket, "EHLO " . $_SERVER['SERVER_NAME'] . "\r\n");
            $this->readResponse($socket);

            // AUTH LOGIN
            fputs($socket, "AUTH LOGIN\r\n");
            $this->readResponse($socket);

            fputs($socket, base64_encode($this->smtp_username) . "\r\n");
            $this->readResponse($socket);

            fputs($socket, base64_encode($this->smtp_password) . "\r\n");
            $this->readResponse($socket);

            // MAIL FROM
            fputs($socket, "MAIL FROM: <{$this->from_email}>\r\n");
            $this->readResponse($socket);

            // RCPT TO
            fputs($socket, "RCPT TO: <{$to}>\r\n");
            $this->readResponse($socket);

            // DATA
            fputs($socket, "DATA\r\n");
            $this->readResponse($socket);

            // Headers y cuerpo
            $message = "From: {$this->from_name} <{$this->from_email}>\r\n";
            $message .= "To: <{$to}>\r\n";
            $message .= "Subject: {$subject}\r\n";
            $message .= "MIME-Version: 1.0\r\n";

            if ($isHtml) {
                $message .= "Content-Type: text/html; charset=UTF-8\r\n";
            } else {
                $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
            }

            $message .= "\r\n";
            $message .= $body;
            $message .= "\r\n.\r\n";

            fputs($socket, $message);
            $this->readResponse($socket);

            // QUIT
            fputs($socket, "QUIT\r\n");
            $this->readResponse($socket);

            fclose($socket);
            return true;

        } catch (Exception $e) {
            error_log("Error enviando correo: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Leer respuesta del servidor SMTP
     */
    private function readResponse($socket) {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') {
                break;
            }
        }
        return $response;
    }

    /**
     * Enviar correo de recuperación de contraseña
     */
    public function sendPasswordReset($to, $token, $username) {
        $resetUrl = url("auth/reset_password.php?token=" . urlencode($token));

        $subject = "Recuperación de Contraseña - Sistema RH";

        $body = "
        <!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Inter', 'Helvetica Neue', Arial, sans-serif;
                    background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
                    padding: 40px 20px;
                    line-height: 1.6;
                }
                .email-wrapper {
                    max-width: 600px;
                    margin: 0 auto;
                    background: white;
                    border-radius: 24px;
                    overflow: hidden;
                    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
                }
                .header {
                    background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%);
                    padding: 50px 40px;
                    text-align: center;
                    position: relative;
                }
                .header::after {
                    content: '';
                    position: absolute;
                    bottom: 0;
                    left: 0;
                    right: 0;
                    height: 4px;
                    background: linear-gradient(90deg, #dc2626, #ef4444, #dc2626);
                }
                .logo-circle {
                    width: 80px;
                    height: 80px;
                    background: rgba(255, 255, 255, 0.2);
                    border-radius: 50%;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    margin-bottom: 20px;
                    backdrop-filter: blur(10px);
                }
                .logo-icon {
                    width: 40px;
                    height: 40px;
                    background: white;
                    border-radius: 12px;
                }
                .header h1 {
                    color: white;
                    font-size: 28px;
                    font-weight: 700;
                    margin: 0;
                    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
                }
                .header p {
                    color: rgba(255, 255, 255, 0.9);
                    margin-top: 10px;
                    font-size: 16px;
                }
                .content {
                    padding: 40px;
                    background: white;
                }
                .greeting {
                    font-size: 18px;
                    color: #111827;
                    margin-bottom: 20px;
                }
                .greeting strong {
                    color: #b91c1c;
                    font-weight: 700;
                }
                .message {
                    color: #4b5563;
                    font-size: 16px;
                    margin-bottom: 15px;
                    line-height: 1.8;
                }
                .button-container {
                    text-align: center;
                    margin: 35px 0;
                }
                .button {
                    display: inline-block;
                    padding: 18px 40px;
                    background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%);
                    color: white !important;
                    text-decoration: none;
                    border-radius: 16px;
                    font-weight: 700;
                    font-size: 16px;
                    box-shadow: 0 10px 30px rgba(185, 28, 28, 0.3);
                    transition: all 0.3s ease;
                }
                .button:hover {
                    box-shadow: 0 15px 40px rgba(185, 28, 28, 0.4);
                    transform: translateY(-2px);
                }
                .link-box {
                    background: #f9fafb;
                    border: 2px solid #e5e7eb;
                    border-radius: 12px;
                    padding: 20px;
                    word-break: break-all;
                    font-size: 14px;
                    color: #6b7280;
                    margin: 20px 0;
                    font-family: 'Courier New', monospace;
                }
                .warning-box {
                    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
                    border-left: 4px solid #f59e0b;
                    border-radius: 12px;
                    padding: 20px;
                    margin: 30px 0;
                    display: flex;
                    align-items: flex-start;
                    gap: 15px;
                }
                .warning-icon {
                    width: 24px;
                    height: 24px;
                    background: #f59e0b;
                    border-radius: 50%;
                    flex-shrink: 0;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    color: white;
                    font-weight: bold;
                    font-size: 16px;
                }
                .warning-content {
                    color: #92400e;
                    font-size: 14px;
                    line-height: 1.6;
                }
                .warning-content strong {
                    color: #78350f;
                }
                .divider {
                    height: 1px;
                    background: linear-gradient(90deg, transparent, #e5e7eb, transparent);
                    margin: 30px 0;
                }
                .footer {
                    background: #f9fafb;
                    padding: 30px 40px;
                    text-align: center;
                    border-top: 1px solid #e5e7eb;
                }
                .footer-title {
                    color: #111827;
                    font-weight: 600;
                    font-size: 14px;
                    margin-bottom: 8px;
                }
                .footer-text {
                    color: #6b7280;
                    font-size: 12px;
                    margin: 5px 0;
                }
                .footer-brand {
                    color: #b91c1c;
                    font-weight: 700;
                    font-size: 16px;
                    margin-top: 15px;
                    display: block;
                }
            </style>
        </head>
        <body>
            <div class='email-wrapper'>
                <div class='header'>
                    <div class='logo-circle'>
                        <div class='logo-icon'></div>
                    </div>
                    <h1>Recuperación de Contraseña</h1>
                    <p>Sistema RH Digital</p>
                </div>

                <div class='content'>
                    <p class='greeting'>Hola <strong>{$username}</strong>,</p>

                    <p class='message'>
                        Recibimos una solicitud para restablecer la contraseña de tu cuenta en el Sistema RH Digital.
                    </p>

                    <p class='message'>
                        Para crear tu nueva contraseña de forma segura, haz clic en el siguiente botón:
                    </p>

                    <div class='button-container'>
                        <a href='{$resetUrl}' class='button'>🔑 Restablecer Mi Contraseña</a>
                    </div>

                    <div class='divider'></div>

                    <p class='message' style='font-size: 14px;'>
                        Si el botón no funciona, copia y pega este enlace en tu navegador:
                    </p>

                    <div class='link-box'>{$resetUrl}</div>

                    <div class='warning-box'>
                        <div class='warning-icon'>!</div>
                        <div class='warning-content'>
                            <strong>Importante:</strong> Este enlace es válido por <strong>1 hora</strong>.
                            Si no solicitaste este cambio de contraseña, puedes ignorar este correo de forma segura.
                            Tu cuenta permanecerá protegida.
                        </div>
                    </div>
                </div>

                <div class='footer'>
                    <p class='footer-title'>Sistema de Recursos Humanos Digital</p>
                    <p class='footer-text'>Este es un correo automático, por favor no responder.</p>
                    <p class='footer-text'>© " . date('Y') . " - Todos los derechos reservados</p>
                    <strong class='footer-brand'>FAMISA</strong>
                </div>
            </div>
        </body>
        </html>
        ";

        return $this->sendViaSocket($to, $subject, $body, true);
    }
}