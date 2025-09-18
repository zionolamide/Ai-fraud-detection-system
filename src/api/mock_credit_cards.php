<?php
/**
 * Mock Credit Card Generator API
 * Provides endpoints for generating and managing mock credit cards for fraud detection simulations
 */

require_once __DIR__ . '/db.php';

class MockCreditCardGenerator {

    /**
     * Generate a valid credit card number using Luhn algorithm
     */
    public static function generateCardNumber($cardType) {
        $prefixes = [
            'visa' => ['4532', '4556', '4916', '4539', '4485', '4716'],
            'mastercard' => ['51', '52', '53', '54', '55'],
            'amex' => ['34', '37'],
            'discover' => ['6011', '65']
        ];

        $lengths = [
            'visa' => 16,
            'mastercard' => 16,
            'amex' => 15,
            'discover' => 16
        ];

        if (!isset($prefixes[$cardType]) || !isset($lengths[$cardType])) {
            throw new Exception("Unsupported card type: $cardType");
        }

        $prefix = $prefixes[$cardType][array_rand($prefixes[$cardType])];
        $length = $lengths[$cardType];

        // Generate random digits
        $cardNumber = $prefix;
        for ($i = strlen($prefix); $i < $length - 1; $i++) {
            $cardNumber .= rand(0, 9);
        }

        // Calculate check digit using Luhn algorithm
        $checkDigit = self::calculateLuhnCheckDigit($cardNumber);
        $cardNumber .= $checkDigit;

        return $cardNumber;
    }

    /**
     * Calculate Luhn check digit
     */
    private static function calculateLuhnCheckDigit($number) {
        $sum = 0;
        $alternate = false;

        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $digit = (int)$number[$i];

            if ($alternate) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $alternate = !$alternate;
        }

        return (10 - ($sum % 10)) % 10;
    }

    /**
     * Generate expiry date
     */
    public static function generateExpiryDate() {
        $month = rand(1, 12);
        $year = date('Y') + rand(1, 5); // 1-5 years from now

        return [
            'month' => $month,
            'year' => $year
        ];
    }

    /**
     * Generate CVV
     */
    public static function generateCVV($cardType) {
        if ($cardType === 'amex') {
            return str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        } else {
            return str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
        }
    }

    /**
     * Generate cardholder name
     */
    public static function generateCardholderName() {
        $firstNames = ['John', 'Jane', 'Michael', 'Sarah', 'David', 'Lisa', 'Robert', 'Emily', 'James', 'Maria'];
        $lastNames = ['Smith', 'Johnson', 'Williams', 'Brown', 'Jones', 'Garcia', 'Miller', 'Davis', 'Rodriguez', 'Martinez'];

        $firstName = $firstNames[array_rand($firstNames)];
        $lastName = $lastNames[array_rand($lastNames)];

        return strtoupper($firstName . ' ' . $lastName);
    }

    /**
     * Generate complete mock credit card
     */
    public static function generateMockCard($cardType = null, $isFraudulent = false) {
        if (!$cardType) {
            $cardTypes = ['visa', 'mastercard', 'amex', 'discover'];
            $cardType = $cardTypes[array_rand($cardTypes)];
        }

        $cardNumber = self::generateCardNumber($cardType);
        $expiry = self::generateExpiryDate();
        $cvv = self::generateCVV($cardType);
        $cardholderName = self::generateCardholderName();

        // Generate balance and credit limit
        $creditLimit = rand(1000, 50000);
        $balance = rand(0, $creditLimit);

        $card = [
            'card_number' => $cardNumber,
            'cardholder_name' => $cardholderName,
            'expiry_month' => $expiry['month'],
            'expiry_year' => $expiry['year'],
            'cvv' => $cvv,
            'card_type' => $cardType,
            'balance' => $balance,
            'credit_limit' => $creditLimit,
            'is_active' => true,
            'is_fraudulent' => $isFraudulent,
            'fraud_type' => $isFraudulent ? self::getRandomFraudType() : null,
            'risk_score' => $isFraudulent ? rand(70, 100) / 100 : rand(0, 30) / 100
        ];

        return $card;
    }

    /**
     * Get random fraud type
     */
    private static function getRandomFraudType() {
        $fraudTypes = [
            'stolen_card',
            'lost_card',
            'counterfeit_card',
            'account_takeover',
            'card_not_present_fraud'
        ];

        return $fraudTypes[array_rand($fraudTypes)];
    }

    /**
     * Save mock card to database
     */
    public static function saveMockCard($cardData) {
        try {
            $pdo = pdo();

            $stmt = $pdo->prepare("
                INSERT INTO mock_credit_cards
                (card_number, cardholder_name, expiry_month, expiry_year, cvv, card_type, balance, credit_limit, is_fraudulent, fraud_type, risk_score)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $cardData['card_number'],
                $cardData['cardholder_name'],
                $cardData['expiry_month'],
                $cardData['expiry_year'],
                $cardData['cvv'],
                $cardData['card_type'],
                $cardData['balance'],
                $cardData['credit_limit'],
                $cardData['is_fraudulent'],
                $cardData['fraud_type'],
                $cardData['risk_score']
            ]);

            return $pdo->lastInsertId();
        } catch (Exception $e) {
            error_log("Failed to save mock card: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all mock cards
     */
    public static function getAllMockCards($limit = 50, $offset = 0) {
        try {
            $pdo = pdo();

            $stmt = $pdo->prepare("
                SELECT * FROM mock_credit_cards
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?
            ");

            $stmt->execute([$limit, $offset]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Failed to get mock cards: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get mock card by ID
     */
    public static function getMockCardById($id) {
        try {
            $pdo = pdo();

            $stmt = $pdo->prepare("SELECT * FROM mock_credit_cards WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Failed to get mock card: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Update mock card
     */
    public static function updateMockCard($id, $data) {
        try {
            $pdo = pdo();

            $fields = [];
            $values = [];

            foreach ($data as $key => $value) {
                $fields[] = "$key = ?";
                $values[] = $value;
            }

            $values[] = $id;

            $stmt = $pdo->prepare("
                UPDATE mock_credit_cards
                SET " . implode(', ', $fields) . "
                WHERE id = ?
            ");

            return $stmt->execute($values);
        } catch (Exception $e) {
            error_log("Failed to update mock card: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete mock card
     */
    public static function deleteMockCard($id) {
        try {
            $pdo = pdo();

            $stmt = $pdo->prepare("DELETE FROM mock_credit_cards WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (Exception $e) {
            error_log("Failed to delete mock card: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Validate credit card number using Luhn algorithm
     */
    public static function validateCardNumber($cardNumber) {
        $cardNumber = preg_replace('/\D/', '', $cardNumber);

        if (strlen($cardNumber) < 13 || strlen($cardNumber) > 19) {
            return false;
        }

        $sum = 0;
        $alternate = false;

        for ($i = strlen($cardNumber) - 1; $i >= 0; $i--) {
            $digit = (int)$cardNumber[$i];

            if ($alternate) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $alternate = !$alternate;
        }

        return $sum % 10 === 0;
    }

    /**
     * Get card type from card number
     */
    public static function getCardType($cardNumber) {
        $cardNumber = preg_replace('/\D/', '', $cardNumber);

        if (preg_match('/^4/', $cardNumber)) {
            return 'visa';
        } elseif (preg_match('/^5[1-5]/', $cardNumber)) {
            return 'mastercard';
        } elseif (preg_match('/^3[47]/', $cardNumber)) {
            return 'amex';
        } elseif (preg_match('/^6(?:011|5)/', $cardNumber)) {
            return 'discover';
        }

        return 'unknown';
    }
}

// API endpoints
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            if ($action === 'generate') {
                $cardType = $_GET['type'] ?? null;
                $isFraudulent = isset($_GET['fraudulent']) && $_GET['fraudulent'] === 'true';

                $card = MockCreditCardGenerator::generateMockCard($cardType, $isFraudulent);
                echo json_encode(['success' => true, 'card' => $card]);
            } elseif ($action === 'list') {
                $limit = (int)($_GET['limit'] ?? 50);
                $offset = (int)($_GET['offset'] ?? 0);

                $cards = MockCreditCardGenerator::getAllMockCards($limit, $offset);
                echo json_encode(['success' => true, 'cards' => $cards]);
            } elseif ($action === 'get') {
                $id = (int)($_GET['id'] ?? 0);
                $card = MockCreditCardGenerator::getMockCardById($id);

                if ($card) {
                    echo json_encode(['success' => true, 'card' => $card]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                }
            } elseif ($action === 'validate') {
                $cardNumber = $_GET['card_number'] ?? '';
                $isValid = MockCreditCardGenerator::validateCardNumber($cardNumber);
                $cardType = MockCreditCardGenerator::getCardType($cardNumber);

                echo json_encode([
                    'success' => true,
                    'valid' => $isValid,
                    'card_type' => $cardType
                ]);
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);

            if ($action === 'save') {
                $cardId = MockCreditCardGenerator::saveMockCard($data);

                if ($cardId) {
                    echo json_encode(['success' => true, 'id' => $cardId]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to save card']);
                }
            } elseif ($action === 'generate_save') {
                $cardType = $data['card_type'] ?? null;
                $isFraudulent = $data['is_fraudulent'] ?? false;

                $card = MockCreditCardGenerator::generateMockCard($cardType, $isFraudulent);
                $cardId = MockCreditCardGenerator::saveMockCard($card);

                if ($cardId) {
                    echo json_encode(['success' => true, 'card' => $card, 'id' => $cardId]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to save generated card']);
                }
            }
            break;

        case 'PUT':
            $id = (int)($_GET['id'] ?? 0);
            $data = json_decode(file_get_contents('php://input'), true);

            $result = MockCreditCardGenerator::updateMockCard($id, $data);

            if ($result) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update card']);
            }
            break;

        case 'DELETE':
            $id = (int)($_GET['id'] ?? 0);
            $result = MockCreditCardGenerator::deleteMockCard($id);

            if ($result) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete card']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
