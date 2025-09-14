<?php
// Include the configuration file
require_once 'config.php';

// Set the content type to JSON so the frontend can understand the response
header('Content-Type: application/json');

/**
 * Establishes a secure database connection using PDO.
 * @return PDO The PDO database connection object.
 */
function getDbConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        die(json_encode(['success' => false, 'error' => 'Database connection failed. Check your DB_NAME in config.php.']));
    }
}

/**
 * Calls the Cohere API to generate a product description.
 * @param string $name The name of the product.
 * @param string $details Additional details about the product.
 * @return array An array containing the generated 'description' and 'short_description' or an 'error'.
 */
function generateDescription($name, $details) {
    $apiKey = COHERE_API_KEY;
    $apiUrl = 'https://api.cohere.ai/v1/chat';

    // The prompt for Cohere
    $prompt = "Generate a compelling product description and a short description for the following product. Return ONLY a single, minified JSON object with two keys: 'description' and 'short_description'. Do not include any other text, explanations, or markdown formatting.

    Product Name: {$name}
    Additional Details: {$details}";

    // The payload structure for Cohere's Chat API
    $payload = json_encode([
        'model' => 'command-r',
        'message' => $prompt,
        'temperature' => 0.8
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);

    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        return ['error' => 'cURL error: ' . $error];
    }
    curl_close($ch);

    $response = json_decode($result, true);

    if ($httpCode !== 200) {
        $errorMessage = $response['message'] ?? 'An unknown API error occurred. Check your API Key.';
        return ['error' => 'Cohere API Error (HTTP ' . $httpCode . '): ' . $errorMessage];
    }
    
    // The response structure for Cohere is different
    if (isset($response['text'])) {
        $jsonString = $response['text'];
        $content = json_decode($jsonString, true);

        if (json_last_error() === JSON_ERROR_NONE && isset($content['description']) && isset($content['short_description'])) {
            return $content; // Success!
        } else {
            return ['error' => 'Failed to parse the JSON content from the AI\'s answer. Raw AI output: ' . $jsonString];
        }
    }
    
    return ['error' => 'Received an unknown response format from the Cohere API.'];
}

// Main logic to handle incoming requests from the frontend
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);

    if ($action === 'generate') {
        $details = filter_input(INPUT_POST, 'details', FILTER_SANITIZE_STRING);

        if (empty($name) || empty($details)) {
            echo json_encode(['success' => false, 'error' => 'Product name and details are required to generate a description.']);
            exit;
        }

        $aiResponse = generateDescription($name, $details);
        
        if (isset($aiResponse['error'])) {
            echo json_encode(['success' => false, 'error' => $aiResponse['error']]);
        } else {
            echo json_encode([
                'success' => true,
                'description' => $aiResponse['description'] ?? '',
                'short_description' => $aiResponse['short_description'] ?? ''
            ]);
        }
    
    } elseif ($action === 'save') {
        $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
        $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING);
        $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
        $short_description = filter_input(INPUT_POST, 'short_description', FILTER_SANITIZE_STRING);

        if (empty($name) || $price === false || empty($category) || empty($_FILES['image'])) {
            echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
            exit;
        }
        
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        $imageFileType = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
        $new_filename = uniqid('product_', true) . '.' . $imageFileType;
        $target_file = $target_dir . $new_filename;
        
        $check = getimagesize($_FILES["image"]["tmp_name"]);
        if($check === false) {
            echo json_encode(['success' => false, 'error' => 'File is not a valid image.']);
            exit;
        }

        if ($_FILES["image"]["size"] > 5000000) { // 5MB limit
            echo json_encode(['success' => false, 'error' => 'Sorry, your file is too large (Max 5MB).']);
            exit;
        }

        $allowed_extensions = ["jpg", "jpeg", "png", "gif"];
        if(!in_array($imageFileType, $allowed_extensions)) {
            echo json_encode(['success' => false, 'error' => 'Sorry, only JPG, JPEG, PNG & GIF files are allowed.']);
            exit;
        }
        
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            try {
                $pdo = getDbConnection();
                $sql = "INSERT INTO products (name, price, category, description, short_description, image_path) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$name, $price, $category, $description, $short_description, $target_file]);
                echo json_encode(['success' => true, 'message' => 'Product saved successfully!']);
            } catch (PDOException $e) {
                // In a real app, log the detailed error: error_log($e->getMessage());
                echo json_encode(['success' => false, 'error' => 'Failed to save product to the database. Check if the "products" table exists.']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Sorry, there was an error uploading your file.']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action specified.']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
}
?>