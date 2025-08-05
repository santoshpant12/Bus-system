<?php
session_start();
require 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if TCPDF is available
define('TCPDF_PATH', __DIR__.'/tcpdf/');
if (!file_exists(TCPDF_PATH.'tcpdf.php')) {
    die('<div style="padding:20px;font-family:Arial;text-align:center;">
        <h2>TCPDF Library Required</h2>
        <p>Please download TCPDF from <a href="https://github.com/tecnickcom/TCPDF" target="_blank">GitHub</a> and extract to a "tcpdf" folder.</p>
        <p><small>Expected path: '.TCPDF_PATH.'tcpdf.php</small></p>
    </div>');
}

require_once(TCPDF_PATH.'tcpdf.php');

// Sample ticket data (in production, fetch from database)
$ticketData = [
    'ticket_id' => 'SMBT-' . strtoupper(uniqid()),
    'passenger_name' => $_SESSION['name'],
    'bus_number' => 'NP-' . rand(1000, 9999),
    'route' => 'Kathmandu to Pokhara',
    'departure' => date('l, F j, Y', strtotime('+3 days')) . ' at 07:15 AM',
    'arrival' => date('l, F j, Y', strtotime('+3 days')) . ' at ~02:30 PM',
    'seat' => rand(1, 50),
    'fare' => 'NPR 1,250',
    'boarding' => 'Koteshwor Bus Park',
    'drop' => 'Pokhara Bus Stand',
    'booking_date' => date('F j, Y \a\t h:i A'),
    'company' => 'SmartBus Nepal',
    'contact' => '+977 1-1234567',
    'email' => 'support@smartbus.com.np',
    'qr_data' => 'SMARTBUS-T-' . uniqid()
];

// Generate QR code URL
$ticketData['qr_code'] = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=".urlencode($ticketData['qr_data']);

// Handle PDF download
if (isset($_GET['download']) && $_GET['download'] == 'pdf') {
    generateTicketPDF($ticketData);
    exit();
}

// Generate PDF ticket function
function generateTicketPDF($data) {
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    
    // Set document info
    $pdf->SetCreator('SmartBus');
    $pdf->SetAuthor('SmartBus Nepal');
    $pdf->SetTitle('Bus Ticket - ' . $data['ticket_id']);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 15, 15);
    $pdf->AddPage();

    // Ticket HTML
    $html = <<<HTML
    <style>
        .ticket {
            background: linear-gradient(to bottom, #f9fafc, #ffffff);
            border: 1px solid #e0e6ed;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .header {
            background: #1e40af;
            color: white;
            padding: 15px;
            margin: -15px -15px 15px -15px;
            border-radius: 5px 5px 0 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .header::before {
            content: "";
            position: absolute;
            top: -50px;
            right: -50px;
            width: 150px;
            height: 150px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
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
            display: flex;
        }
        .info-label {
            font-weight: bold;
            width: 120px;
            color: #555;
        }
        .qr-section {
            text-align: center;
            margin-left: 20px;
        }
        .qr-box {
            border: 1px dashed #ddd;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .bus-badge {
            background: #1e40af;
            color: white;
            padding: 8px 12px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 5px;
        }
        .footer {
            margin-top: 15px;
            text-align: center;
            font-size: 12px;
            color: #777;
            border-top: 1px dashed #ddd;
            padding-top: 10px;
        }
    </style>

    <div class="ticket">
        <div class="header">
            <h2>SMARTBUS TICKET</h2>
            <small>Enjoy your journey with us</small>
        </div>

        <div class="ticket-body">
            <div class="ticket-info">
                <div class="info-row">
                    <div class="info-label">Ticket No:</div>
                    <div class="info-value">{$data['ticket_id']}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Passenger:</div>
                    <div class="info-value">{$data['passenger_name']}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Departure:</div>
                    <div class="info-value">{$data['departure']}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Arrival:</div>
                    <div class="info-value">{$data['arrival']}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Boarding:</div>
                    <div class="info-value">{$data['boarding']}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Drop Point:</div>
                    <div class="info-value">{$data['drop']}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Fare:</div>
                    <div class="info-value">{$data['fare']}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Booked On:</div>
                    <div class="info-value">{$data['booking_date']}</div>
                </div>
            </div>

            <div class="qr-section">
                <div class="qr-box">
                    <img src="{$data['qr_code']}" width="120">
                </div>
                <div class="bus-badge">
                    {$data['bus_number']} • Seat: {$data['seat']}
                </div>
            </div>
        </div>

        <div class="footer">
            {$data['company']} • {$data['contact']}<br>
            Please carry this ticket and arrive 30 minutes before departure
        </div>
    </div>
HTML;

    // Output PDF
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output('smartbus_ticket_'.$data['ticket_id'].'.pdf', 'D');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Ticket - SmartBus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary: #1e40af;
            --primary-light: #3b82f6;
            --text: #333;
            --text-light: #64748b;
            --border: #e2e8f0;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f8fafc;
            color: var(--text);
            line-height: 1.6;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .ticket-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-bottom: 30px;
            border: 1px solid var(--border);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .ticket-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 25px rgba(0,0,0,0.1);
        }

        .ticket-header {
            background: linear-gradient(45deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            padding: 25px;
            position: relative;
            overflow: hidden;
            text-align: center;
        }

        .ticket-header::before {
            content: "";
            position: absolute;
            top: -50px;
            right: -50px;
            width: 150px;
            height: 150px;
            background: rgba(255,255,255,0.15);
            border-radius: 50%;
        }

        .ticket-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
            position: relative;
        }

        .ticket-subtitle {
            opacity: 0.9;
            font-size: 16px;
        }

        .ticket-body {
            padding: 30px;
            display: flex;
            flex-wrap: wrap;
            background: linear-gradient(to bottom, #ffffff, #f9fafc);
        }

        .ticket-info {
            flex: 1;
            min-width: 300px;
        }

        .info-row {
            display: flex;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px dashed var(--border);
        }

        .info-label {
            font-weight: 600;
            color: var(--text-light);
            width: 140px;
        }

        .info-value {
            flex: 1;
        }

        .ticket-qr {
            text-align: center;
            min-width: 200px;
            margin-left: 30px;
            padding-left: 30px;
            border-left: 2px dashed var(--border);
        }

        @media (max-width: 768px) {
            .ticket-qr {
                border-left: none;
                border-top: 2px dashed var(--border);
                margin: 30px 0 0 0;
                padding: 20px 0 0 0;
            }
        }

        .qr-container {
            background: white;
            padding: 15px;
            display: inline-block;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            margin-bottom: 15px;
        }

        .bus-badge {
            background: var(--primary);
            color: white;
            padding: 12px 20px;
            border-radius: 30px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .ticket-footer {
            background: #f9fafc;
            padding: 20px;
            text-align: center;
            font-size: 14px;
            color: var(--text-light);
            border-top: 1px solid var(--border);
        }

        .actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 14px 25px;
            border-radius: 8px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            border: none;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.4);
        }

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--border);
        }

        .btn-secondary:hover {
            background: #f8fafc;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .btn-back {
            background: #f1f5f9;
            color: #64748b;
        }

        .btn-back:hover {
            background: #e2e8f0;
        }

        .alert {
            padding: 15px 20px;
            background: #d1fae5;
            color: #065f46;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert i {
            font-size: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($_GET['sent']) && $_GET['sent'] == 'email'): ?>
        <div class="alert">
            <i class="fas fa-check-circle"></i>
            <div>Ticket has been sent to your email address!</div>
        </div>
        <?php endif; ?>

        <div class="ticket-container">
            <div class="ticket-header">
                <h1 class="ticket-title">E-Ticket</h1>
                <div class="ticket-subtitle">Your travel details</div>
            </div>

            <div class="ticket-body">
                <div class="ticket-info">
                    <div class="info-row">
                        <div class="info-label">Ticket Number</div>
                        <div class="info-value"><?= $ticketData['ticket_id'] ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Passenger</div>
                        <div class="info-value"><?= $ticketData['passenger_name'] ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Route</div>
                        <div class="info-value"><?= $ticketData['route'] ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Departure</div>
                        <div class="info-value"><?= $ticketData['departure'] ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Arrival</div>
                        <div class="info-value"><?= $ticketData['arrival'] ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Boarding Point</div>
                        <div class="info-value"><?= $ticketData['boarding'] ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Drop Point</div>
                        <div class="info-value"><?= $ticketData['drop'] ?></div>
                    </div>
                </div>

                <div class="ticket-qr">
                    <div class="qr-container">
                        <img src="<?= $ticketData['qr_code'] ?>" width="160">
                    </div>
                    <div class="bus-badge">
                        <i class="fas fa-bus"></i>
                        <?= $ticketData['bus_number'] ?> • Seat <?= $ticketData['seat'] ?>
                    </div>
                </div>
            </div>

            <div class="ticket-footer">
                <strong><?= $ticketData['company'] ?></strong> • <?= $ticketData['contact'] ?> • <?= $ticketData['email'] ?>
                <div style="margin-top: 10px;">Please present this ticket at boarding</div>
            </div>
        </div>

        <div class="actions">
            <a href="print_ticket.php?download=pdf" class="btn btn-primary">
                <i class="fas fa-file-pdf"></i> Download PDF
            </a>
            <a href="mail_ticket.php?ticket=<?= $ticketData['ticket_id'] ?>" class="btn btn-secondary">
                <i class="fas fa-envelope"></i> Email Ticket
            </a>
            <a href="index.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
</body>
</html>
