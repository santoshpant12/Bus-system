<?php
session_start();
require 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if ticket ID is provided
if (!isset($_GET['ticket'])) {
    header("Location: dashboard.php");
    exit();
}

$ticket_id = $_GET['ticket'];

// Include TCPDF library
require_once('tcpdf/tcpdf.php');

// Function to fetch ticket data from database (sample implementation)
function fetchTicketData($ticket_id) {
    // In a real application, you would query your database here
    // This is just a sample implementation
    return [
        'ticket_id' => $ticket_id,
        'passenger_name' => $_SESSION['name'],
        'email' => $_SESSION['email'], // Assuming email is stored in session
        'bus_number' => 'NP-' . rand(1000, 9999),
        'route' => 'Kathmandu to Pokhara',
        'departure' => date('l, F j, Y', strtotime('+3 days')) . ' at 07:15 AM',
        'arrival' => date('l, F j, Y', strtotime('+3 days')) . ' at ~02:30 PM',
        'seat' => rand(1, 50),
        'fare' => 'NPR 1,250',
        'boarding' => 'Koteshwor Bus Park',
        'drop' => 'Pokhara Bus Stand',
        'company' => 'SmartBus Nepal',
        'contact' => '+977 1-1234567'
    ];
}

// Function to generate PDF content
function generateTicketPDF($ticketData) {
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator('SmartBus');
    $pdf->SetAuthor('SmartBus Nepal');
    $pdf->SetTitle('Bus Ticket - ' . $ticketData['ticket_id']);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 15, 15);
    $pdf->AddPage();

    // Ticket HTML content
    $html = <<<HTML
    <style>
        .ticket {
            border: 1px solid #ddd;
            padding: 15px;
            background: #f9f9f9;
        }
        .header {
            background: #1e40af;
            color: white;
            padding: 15px;
            margin-bottom: 15px;
            text-align: center;
        }
        .ticket-body {
            display: flex;
            flex-wrap: wrap;
        }
        .ticket-info {
            flex: 1;
            min-width: 200px;
        }
        .info-row {
            margin-bottom: 10px;
        }
        .info-label {
            font-weight: bold;
            color: #555;
        }
        .qr-code {
            margin: 15px auto;
            text-align: center;
        }
        .footer {
            margin-top: 15px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }
    </style>

    <div class="ticket">
        <div class="header">
            <h2>SMARTBUS TICKET</h2>
        </div>
        
        <div class="ticket-body">
            <div class="ticket-info">
                <div class="info-row">
                    <span class="info-label">Ticket No:</span> {$ticketData['ticket_id']}
                </div>
                <div class="info-row">
                    <span class="info-label">Passenger:</span> {$ticketData['passenger_name']}
                </div>
                <div class="info-row">
                    <span class="info-label">Bus No:</span> {$ticketData['bus_number']}
                </div>
                <div class="info-row">
                    <span class="info-label">Route:</span> {$ticketData['route']}
                </div>
                <div class="info-row">
                    <span class="info-label">Departure:</span> {$ticketData['departure']}
                </div>
                <div class="info-row">
                    <span class="info-label">Arrival:</span> {$ticketData['arrival']}
                </div>
                <div class="info-row">
                    <span class="info-label">Seat No:</span> {$ticketData['seat']}
                </div>
            </div>
        </div>
        
        <div class="footer">
            {$ticketData['company']} • {$ticketData['contact']}<br>
            Please present this ticket at boarding
        </div>
    </div>
HTML;

    // Generate PDF
    $pdf->writeHTML($html, true, false, true, false, '');
    
    // Return PDF content
    return $pdf->Output('', 'S');
}

// Function to send email with attachment
function sendTicketEmail($to_email, $ticket_data, $pdf_content) {
    $subject = "Your SmartBus Ticket - " . $ticket_data['ticket_id'];
    $message = "
    <html>
    <head>
        <title>Your Bus Ticket</title>
    </head>
    <body>
        <h2>Hello {$ticket_data['passenger_name']},</h2>
        <p>Your SmartBus ticket is attached to this email.</p>
        
        <h3>Ticket Details:</h3>
        <p><strong>Route:</strong> {$ticket_data['route']}</p>
        <p><strong>Departure:</strong> {$ticket_data['departure']}</p>
        <p><strong>Bus Number:</strong> {$ticket_data['bus_number']}</p>
        <p><strong>Seat Number:</strong> {$ticket_data['seat']}</p>
        
        <p>Please print this ticket or show it on your mobile device at boarding.</p>
        
        <p>Safe travels!<br>
        SmartBus Nepal Team</p>
    </body>
    </html>
    ";
    
    // Email headers
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: SmartBus <noreply@smartbus.com.np>\r\n";
    $headers .= "Reply-To: support@smartbus.com.np\r\n";
    
    // Boundary for attachment
    $boundary = md5(time());
    $headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";
    
    // Email body with attachment
    $body = "--$boundary\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
    $body .= $message . "\r\n\r\n";
    
    // Attachment
    $body .= "--$boundary\r\n";
    $body .= "Content-Type: application/pdf; name=\"smartbus_ticket_{$ticket_data['ticket_id']}.pdf\"\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n";
    $body .= "Content-Disposition: attachment; filename=\"smartbus_ticket_{$ticket_data['ticket_id']}.pdf\"\r\n\r\n";}