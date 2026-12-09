<?php
                use Twilio\Rest\Client;

                // Update the path below to your autoload.php,
                // see https://getcomposer.org/doc/01-basic-usage.md
                require_once '/path/to/vendor/autoload.php';
                require_once __DIR__ . '/config.php';

                // Twilio configuration
                $sid = SB_TWILIO_SID;
                $token = SB_TWILIO_TOKEN;
                $twilio = new Client($sid, $token);

                // Check if the form is submitted
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    // Get form input values
                    $name = $_POST['name'];
                    $email = $_POST['email'];
                    $messageContent = $_POST['message'];

                    // Your Twilio phone number (replace with your Twilio number)
                    $twilioPhoneNumber = "+12298007219";

                    // Recipient's phone number (replace with the number you want to send the message to)
                    $recipientPhoneNumber = "+919763633212";

                    // Compose the message to be sent
                    $message = "Message from: $name ($email)\n\n$messageContent";

                    // Send the message using Twilio
                    $twilio->messages->create(
                        $recipientPhoneNumber,
                        array(
                            "from" => $twilioPhoneNumber,
                            "body" => $message
                        )
                    );

                    // Redirect to a thank-you page or display a success message
                    header("Location: thank_you_page.php");
                    exit();
                }
                ?>
                