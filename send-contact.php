<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];
    
    // Validate form data
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $_SESSION['error'] = "Please fill in all required fields.";
        header("Location: contact.php");
        exit();
    }
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Please enter a valid email address.";
        header("Location: contact.php");
        exit();
    }
    
    // Database connection
    $conn = new mysqli('localhost', 'root', '', 'school_management');
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Insert contact message into database
    $stmt = $conn->prepare("
        INSERT INTO contact_messages 
        (name, email, phone, subject, message, status, created_at) 
        VALUES (?, ?, ?, ?, ?, 'new', NOW())
    ");
    
    $stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);
    
    if ($stmt->execute()) {
        // Send email to school
        $to = "info@iganganursing.edu.ug";
        $email_subject = "New Contact Form Submission: " . $subject;
        $email_body = "
            <html>
            <head>
                <title>New Contact Form Submission</title>
            </head>
            <body>
                <h2>New Contact Form Submission</h2>
                <p><strong>Name:</strong> $name</p>
                <p><strong>Email:</strong> $email</p>
                <p><strong>Phone:</strong> $phone</p>
                <p><strong>Subject:</strong> $subject</p>
                <p><strong>Message:</strong></p>
                <p>$message</p>
                <hr>
                <p><em>This message was sent from the Iganga School of Nursing and Midwifery website.</em></p>
            </body>
            </html>
        ";
        
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: $name <$email>" . "\r\n";
        $headers .= "Reply-To: $email" . "\r\n";
        
        // Uncomment the line below to actually send email
        // mail($to, $email_subject, $email_body, $headers);
        
        $_SESSION['success'] = "Your message has been sent successfully! We will get back to you soon.";
    } else {
        $_SESSION['error'] = "Error sending message. Please try again later.";
    }
    
    $conn->close();
    header("Location: contact.php");
    exit();
}
?>
