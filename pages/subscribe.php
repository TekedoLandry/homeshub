<?php
/**
 * Subscribe Page
 * Allows users to choose a subscription plan and payment method
 */

session_start();
require_once '../includes/config.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscribe - HomesHub</title>
    <style>
        /* Internal CSS */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f8f9fa; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; margin-bottom: 20px; }
        .plan { border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; border-radius: 4px; }
        .plan h3 { margin-bottom: 10px; }
        input[type="radio"] { margin-right: 10px; }
        .payment-method { margin-top: 20px; }
        button { width: 100%; padding: 10px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Choose Subscription Plan</h2>
        <form action="../api/subscribe.php" method="POST">
            <div class="plan">
                <input type="radio" id="standard" name="plan" value="standard" required>
                <label for="standard">
                    <h3>Standard - 2,000 XAF per listing</h3>
                    <p>Basic visibility for listings.</p>
                </label>
            </div>
            <div class="plan">
                <input type="radio" id="featured" name="plan" value="featured">
                <label for="featured">
                    <h3>Featured - 10,000 XAF/week</h3>
                    <p>Top of search results + "Verified" tag.</p>
                </label>
            </div>
            <div class="plan">
                <input type="radio" id="bronze" name="plan" value="bronze">
                <label for="bronze">
                    <h3>Bronze - 15,000 XAF/month</h3>
                    <p>10 listings + contact unlocks.</p>
                </label>
            </div>
            <div class="plan">
                <input type="radio" id="gold" name="plan" value="gold">
                <label for="gold">
                    <h3>Gold - 30,000 XAF/month</h3>
                    <p>Unlimited listings + profile badge + analytics.</p>
                </label>
            </div>
            <div class="payment-method">
                <h3>Choose Payment Method</h3>
                <button type="submit" name="payment_method" value="orange_money">Pay with Orange Money</button>
                <button type="submit" name="payment_method" value="momo">Pay with MOMO</button>
            </div>
        </form>
    </div>
</body>
</html>