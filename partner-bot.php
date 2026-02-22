<?php
// partner-bot.php
// Start session to get partner ID
session_start();

// Include the database connection
include 'includes/db_connection.php';

// Read input question
 $input = json_decode(file_get_contents('php://input'), true);
 $question = trim($input['question'] ?? '');

if (!$question) {
    echo json_encode(['answer' => 'Please ask a question.']);
    exit;
}

// Get the current partner ID from session
 $partner_id = $_SESSION['partner_id'] ?? 1; // Default to 1 if not in session

// Convert question to lowercase for keyword matching
 $qLower = strtolower($question);

// Prepare static responses based on keywords
if (strpos($qLower, 'partner') !== false) {
    // List partner info
    $stmt = $pdo->prepare("SELECT name, email, phone, address FROM partners WHERE id = ?");
    $stmt->execute([$partner_id]);
    $partner = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($partner) {
        $answer = "Your partner info:\nName: {$partner['name']}\nEmail: {$partner['email']}\nPhone: {$partner['phone']}\nAddress: {$partner['address']}";
    } else {
        $answer = "Partner information not found.";
    }
} elseif (strpos($qLower, 'products') !== false || strpos($qLower, 'product') !== false) {
    // List products
    $stmt = $pdo->prepare("SELECT name, description, price FROM products WHERE partner_id = ? LIMIT 3");
    $stmt->execute([$partner_id]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($products) {
        $answer = "Here are some products:\n";
        foreach ($products as $prod) {
            $answer .= "- {$prod['name']}: \${$prod['price']} - {$prod['description']}\n";
        }
    } else {
        $answer = "No products found.";
    }
} elseif (strpos($qLower, 'purchase') !== false || strpos($qLower, 'buy') !== false || strpos($qLower, 'order') !== false) {
    // Information about purchasing
    $answer = "To purchase an item, you can:\n";
    $answer .= "1. Browse our products catalog\n";
    $answer .= "2. Contact one of our agents for assistance\n";
    $answer .= "3. Place an order through our online system\n";
    $answer .= "Would you like to see our available products or contact an agent?";
} elseif (strpos($qLower, 'orders') !== false || strpos($qLower, 'order history') !== false) {
    // Recent orders
    $stmt = $pdo->prepare("SELECT order_reference, status, total_amount FROM orders WHERE lead_id IN (SELECT id FROM leads WHERE partner_id = ?) ORDER BY order_date DESC LIMIT 3");
    $stmt->execute([$partner_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($orders) {
        $answer = "Recent orders:\n";
        foreach ($orders as $order) {
            $answer .= "- Ref: {$order['order_reference']} | Status: {$order['status']} | Amount: \${$order['total_amount']}\n";
        }
    } else {
        $answer = "No recent orders found.";
    }
} elseif (strpos($qLower, 'leads') !== false || strpos($qLower, 'lead') !== false) {
    // Partner leads
    $stmt = $pdo->prepare("SELECT customer_name, status FROM leads WHERE partner_id = ? ORDER BY created_at DESC LIMIT 3");
    $stmt->execute([$partner_id]);
    $leads = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($leads) {
        $answer = "Your latest leads:\n";
        foreach ($leads as $lead) {
            $answer .= "- {$lead['customer_name']}: Status - {$lead['status']}\n";
        }
    } else {
        $answer = "No leads found.";
    }
} elseif (strpos($qLower, 'agent') !== false || strpos($qLower, 'agents') !== false || strpos($qLower, 'get an agent') !== false) {
    // Agent info
    $stmt = $pdo->prepare("SELECT name, email, phone FROM agents WHERE partner_id = ? LIMIT 3");
    $stmt->execute([$partner_id]);
    $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($agents) {
        $answer = "Your agents:\n";
        foreach ($agents as $agent) {
            $answer .= "- {$agent['name']} | Email: {$agent['email']} | Phone: {$agent['phone']}\n";
        }
    } else {
        $answer = "No agents found. Please contact our support team for assistance.";
    }
} elseif (strpos($qLower, 'hello') !== false || strpos($qLower, 'hi') !== false) {
    // Greeting
    $answer = "Hello! I'm here to help. You can ask me about your partner info, products, orders, leads, or agents.";
} else {
    // Default fallback with suggestions
    $answer = "I'm not sure how to help with that. You can ask me about:\n";
    $answer .= "- Your partner information\n";
    $answer .= "- Products and purchasing\n";
    $answer .= "- Your order history\n";
    $answer .= "- Your leads\n";
    $answer .= "- Your agents\n";
    $answer .= "Type 'help' for more options.";
}

echo json_encode(['answer' => $answer]);