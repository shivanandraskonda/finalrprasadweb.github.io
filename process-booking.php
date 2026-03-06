<?php
/**
 * Laundry Booking Processor - Final Stable Version 2026
 * Fix: Capturing all missing fields (Service, Priority, UserType)
 */

ob_start(); 
session_start();

// 1. THE TIMEZONE FIX
date_default_timezone_set('Asia/Kolkata'); 

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 2. DATA COLLECTION (Including the missing fields)
    $name         = htmlspecialchars(trim($_POST['customer_name']));
    $phone        = preg_replace('/[^0-9]/', '', $_POST['whatsapp_num']); 
    $address      = htmlspecialchars(trim($_POST['address']));
    $pickup_date  = $_POST['pickup_date']; 
    $time_slot    = $_POST['time_slot'];
    $submit_type  = $_POST['submit_type'] ?? 'standard';
    
    // NEW FIELDS CAPTURED HERE:
    $user_type    = $_POST['userType'] ?? 'Not Specified';
    $service      = $_POST['service'] ?? 'Not Specified';
    $priority     = $_POST['deliverySpeed'] ?? 'Standard';

    $today = date('Y-m-d');
    $current_hour = (int)date('H');

    // 3. SERVER-SIDE GUARD: PREVENT PAST DATES
    if ($pickup_date < $today) {
        render_error("Invalid Date", "You selected a past date. Please go back and select a future date.");
        exit();
    }

    // 4. SERVER-SIDE GUARD: PREVENT EXPIRED SLOTS
    if ($pickup_date === $today) {
        $is_expired = false;
        if ($time_slot === "Morning" && $current_hour >= 11) $is_expired = true;
        if ($time_slot === "Afternoon" && $current_hour >= 15) $is_expired = true;
        if ($time_slot === "Evening" && $current_hour >= 19) $is_expired = true;
        if ($time_slot === "Night" && $current_hour >= 21) $is_expired = true;

        if ($is_expired) {
            render_error("Slot Closed", "This slot for today is already closed. Please pick a later time.");
            exit();
        }
    }

    // 5. DATA LOGGING (Detailed)
    $order_id = strtoupper(substr(uniqid(), -4));
    $entry = [
        'id'       => $order_id,
        'timestamp'=> date('Y-m-d H:i:s'),
        'name'     => $name,
        'phone'    => $phone,
        'type'     => $user_type,
        'service'  => $service,
        'priority' => $priority,
        'pickup'   => "$pickup_date ($time_slot)",
        'address'  => $address
    ];
    
    $data = json_decode(file_exists('bookings.json') ? file_get_contents('bookings.json') : '[]', true);
    $data[] = $entry;
    file_put_contents('bookings.json', json_encode($data, JSON_PRETTY_PRINT));

    // 6. THE REDIRECT SOLUTION
    if ($submit_type === "whatsapp") {
        $biz_num = "919869531944";
        
        // FORMATTED WHATSAPP MESSAGE
        $wa_msg = "🧺 *NEW LAUNDRY ORDER #$order_id*\n\n";
        $wa_msg .= "👤 *Customer:* $name ($user_type)\n";
        $wa_msg .= "📞 *Contact:* $phone\n";
        $wa_msg .= "🧹 *Service:* $service\n";
        $wa_msg .= "⚡ *Priority:* $priority\n";
        $wa_msg .= "🏠 *Address:* $address\n";
        $wa_msg .= "📅 *Pickup:* $pickup_date\n";
        $wa_msg .= "⏰ *Slot:* $time_slot";

        $wa_url = "https://api.whatsapp.com/send?phone=$biz_num&text=" . urlencode($wa_msg);

        ob_end_clean(); 
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica; display: flex; align-items: center; justify-content: center; height: 100vh; background: #f8f9fa; margin: 0; color: #333; }
                .card { background: white; padding: 40px; border-radius: 24px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); text-align: center; max-width: 400px; width: 90%; }
                .btn { display: block; background: #25D366; color: white; text-decoration: none; padding: 18px; border-radius: 12px; font-weight: bold; margin-top: 25px; font-size: 18px; transition: 0.3s; }
                .order-id { color: #17a2b8; font-weight: bold; }
                .spinner { border: 3px solid #f3f3f3; border-top: 3px solid #25D366; border-radius: 50%; width: 20px; height: 20px; animation: spin 1s linear infinite; display: inline-block; vertical-align: middle; margin-right: 10px; }
                @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
            </style>
        </head>
        <body>
            <div class="card">
                <div style="font-size: 50px; margin-bottom: 10px;">✅</div>
                <h2 style="margin-bottom: 5px;">Order <span class="order-id">#<?php echo $order_id; ?></span> Saved</h2>
                <p style="color: #666;">Data secured. Redirecting to WhatsApp to finalize your pickup...</p>
                
                <a href="<?php echo $wa_url; ?>" class="btn">
                    Confirm on WhatsApp
                </a>
                
                <p style="font-size: 12px; margin-top: 20px; color: #999;">Not redirecting? Tap the button above.</p>
            </div>
            <script>
                // Short delay to ensure user sees the success state before redirecting
                setTimeout(function(){ window.location.href = "<?php echo $wa_url; ?>"; }, 1500);
            </script>
        </body>
        </html>
        <?php
        exit();
    } else {
        // STANDARD BOOKING SUCCESS VIEW
        ob_end_clean();
        render_success($order_id, $name, $pickup_date, $time_slot, $service);
        exit();
    }
}

function render_error($t, $m) {
    echo "<div style='text-align:center; padding:100px 20px; font-family:sans-serif;'>
            <h2 style='color:#dc3545;'>$t</h2>
            <p>$m</p>
            <br><a href='javascript:history.back()' style='color:#003366; font-weight:bold;'>← Try Again</a>
          </div>";
}

function render_success($id, $n, $d, $s, $svc) {
    echo "<div style='text-align:center; padding:100px 20px; font-family:sans-serif;'>
            <div style='font-size: 60px;'>🎉</div>
            <h2 style='color:#28a745;'>Booking Confirmed!</h2>
            <p>Thank you <strong>$n</strong>. Your <strong>$svc</strong> order <strong>#$id</strong> has been logged.</p>
            <p>Pickup scheduled for <strong>$d</strong> during the <strong>$s</strong> slot.</p>
            <br><a href='index.html' style='text-decoration:none; background:#003366; color:white; padding:10px 20px; border-radius:5px;'>Back to Home</a>
          </div>";
}
?>