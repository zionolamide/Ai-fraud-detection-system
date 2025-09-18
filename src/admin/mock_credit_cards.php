<?php
session_start();
require_once __DIR__ . '/../../api/db.php';
require_once __DIR__ . '/../../api/security.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header('Location: ../../index.php');
    exit();
}

function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Get mock credit cards from database
$cards = pdo()->query("SELECT * FROM mock_credit_cards ORDER BY created_at DESC LIMIT 100")->fetchAll();

$activePage = 'mock_credit_cards';
include __DIR__ . '/includes/layout.php';
?>

<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-credit-card me-2"></i>Mock Credit Card Generator</h1>
            <p class="text-muted mb-0">Generate and manage mock credit cards for testing fraud detection</p>
        </div>
        <div class="btn-group">
            <button onclick="showGeneratorForm()" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Generate New Card
            </button>
            <button onclick="generateFraudulentCard()" class="btn btn-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>Fraudulent Card
            </button>
            <button onclick="refreshCards()" class="btn btn-outline-secondary">
                <i class="fas fa-sync me-2"></i>Refresh
            </button>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">Total Cards</div>
                        <div class="h3 mb-1 fw-bold text-primary"><?php echo esc(count($cards)); ?></div>
                        <div class="text-muted small">Mock credit cards</div>
                    </div>
                    <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-credit-card fa-2x text-primary"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">Fraudulent Cards</div>
                        <div class="h3 mb-1 fw-bold text-danger">
                            <?php echo esc(count(array_filter($cards, fn($c) => $c['is_fraudulent']))); ?>
                        </div>
                        <div class="text-muted small">High risk cards</div>
                    </div>
                    <div class="bg-danger bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">Active Cards</div>
                        <div class="h3 mb-1 fw-bold text-success">
                            <?php echo esc(count(array_filter($cards, fn($c) => $c['status'] === 'active'))); ?>
                        </div>
                        <div class="text-muted small">Currently active</div>
                    </div>
                    <div class="bg-success bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-check-circle fa-2x text-success"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
            <div class="card stats-card h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="flex-grow-1">
                        <div class="text-muted small text-uppercase fw-bold mb-2">Avg Risk Score</div>
                        <div class="h3 mb-1 fw-bold text-warning">
                            <?php
                            $avgRisk = count($cards) > 0 ? array_sum(array_column($cards, 'risk_score')) / count($cards) : 0;
                            echo esc(number_format($avgRisk, 1));
                            ?>%
                        </div>
                        <div class="text-muted small">Average risk level</div>
                    </div>
                    <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                        <i class="fas fa-chart-line fa-2x text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Generation Form -->
    <div class="card mb-4" id="cardGeneratorForm" style="display: none;">
        <div class="card-header bg-primary text-white">
            <h5 class="card-title mb-0">
                <i class="fas fa-cogs me-2"></i>Card Generation Options
            </h5>
        </div>
        <div class="card-body">
            <form id="generateCardForm" onsubmit="generateCard(event)">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="cardType" class="form-label">Card Type</label>
                        <select class="form-select" id="cardType" name="card_type">
                            <option value="">Random</option>
                            <option value="visa">Visa</option>
                            <option value="mastercard">Mastercard</option>
                            <option value="amex">American Express</option>
                            <option value="discover">Discover</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="isFraudulent" class="form-label">Card Status</label>
                        <select class="form-select" id="isFraudulent" name="is_fraudulent">
                            <option value="false">Legitimate</option>
                            <option value="true">Fraudulent</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="creditLimit" class="form-label">Credit Limit ($)</label>
                        <input type="number" class="form-control" id="creditLimit" name="credit_limit" min="1000" max="50000" value="10000">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-magic me-2"></i>Generate Card
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="hideGeneratorForm()">
                                <i class="fas fa-times me-2"></i>Cancel
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Generated Card Display -->
    <div class="card mb-4" id="generatedCardDisplay" style="display: none;">
        <div class="card-header bg-success text-white">
            <h5 class="card-title mb-0">
                <i class="fas fa-credit-card me-2"></i>Generated Card Details
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="credit-card-preview border rounded p-3 bg-light" id="creditCardPreview">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="chip bg-warning rounded" style="width: 40px; height: 30px;"></div>
                            <div id="cardTypeIcon">
                                <i class="fab fa-cc-visa fa-2x text-primary"></i>
                            </div>
                        </div>
                        <div class="card-number mb-3 fs-5 fw-bold" id="cardNumberDisplay">**** **** **** ****</div>
                        <div class="d-flex justify-content-between">
                            <div>
                                <small class="text-muted">CARDHOLDER NAME</small>
                                <div class="fw-bold" id="cardholderDisplay">JOHN DOE</div>
                            </div>
                            <div>
                                <small class="text-muted">VALID THRU</small>
                                <div class="fw-bold" id="expiryDisplay">12/25</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card-info">
                        <h6 class="mb-3">Card Information:</h6>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="border rounded p-2">
                                    <small class="text-muted">CVV</small>
                                    <div class="fw-bold" id="cvvDisplay">***</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="border rounded p-2">
                                    <small class="text-muted">Balance</small>
                                    <div class="fw-bold text-success" id="balanceDisplay">$0.00</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="border rounded p-2">
                                    <small class="text-muted">Credit Limit</small>
                                    <div class="fw-bold text-primary" id="limitDisplay">$10,000.00</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="border rounded p-2">
                                    <small class="text-muted">Risk Score</small>
                                    <div class="fw-bold" id="riskScoreDisplay">0.00%</div>
                                </div>
                            </div>
                        </div>
                        <div id="fraudAlert" class="alert alert-danger mt-3" style="display: none;">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Fraudulent Card!</strong>
                            <br>Type: <span id="fraudTypeDisplay"></span>
                        </div>
                    </div>
                    <div class="mt-3 d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="button" class="btn btn-primary" id="saveCardBtn" onclick="saveCard()">
                            <i class="fas fa-save me-2"></i>Save to Database
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="hideGeneratedCard()">
                            <i class="fas fa-times me-2"></i>Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cards List -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-list me-2"></i>Mock Credit Cards Database
                <span class="badge bg-secondary ms-2" id="totalCardsCount"><?php echo esc(count($cards)); ?></span>
            </h5>
            <div class="input-group" style="max-width: 300px;">
                <span class="input-group-text"><i class="fas fa-search"></i></span>
                <input type="text" class="form-control" id="cardSearch" placeholder="Search cards...">
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($cards)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-credit-card fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No mock credit cards found</h5>
                    <p class="text-muted">Generate your first mock credit card to get started.</p>
                    <button onclick="showGeneratorForm()" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Generate First Card
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="cardsTable">
                        <thead class="table-light">
                            <tr>
                                <th>Card Number</th>
                                <th>Cardholder</th>
                                <th>Type</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Risk Score</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="cardsTableBody">
                            <?php foreach ($cards as $card): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="me-2">
                                            <?php
                                            $cardType = strtolower($card['card_type'] ?? 'visa');
                                            $iconClass = match($cardType) {
                                                'visa' => 'fab fa-cc-visa text-primary',
                                                'mastercard' => 'fab fa-cc-mastercard text-danger',
                                                'amex' => 'fab fa-cc-amex text-blue',
                                                'discover' => 'fab fa-cc-discover text-orange',
                                                default => 'fas fa-credit-card text-secondary'
                                            };
                                            ?>
                                            <i class="<?php echo $iconClass; ?> fa-lg"></i>
                                        </div>
                                        <code><?php echo esc(substr($card['card_number'], 0, 4) . ' **** **** ' . substr($card['card_number'], -4)); ?></code>
                                    </div>
                                </td>
                                <td><?php echo esc($card['cardholder_name']); ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo esc(ucfirst($card['card_type'] ?? 'visa')); ?></span>
                                </td>
                                <td>$<?php echo esc(number_format($card['balance'] ?? 0, 2)); ?></td>
                                <td>
                                    <?php if ($card['is_fraudulent']): ?>
                                        <span class="badge bg-danger">Fraudulent</span>
                                    <?php elseif ($card['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?php echo esc(ucfirst($card['status'] ?? 'inactive')); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo ($card['risk_score'] ?? 0) >= 0.8 ? 'danger' : (($card['risk_score'] ?? 0) >= 0.5 ? 'warning' : 'success'); ?>">
                                        <?php echo esc(number_format(($card['risk_score'] ?? 0) * 100, 1)); ?>%
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary" onclick="viewCard(<?php echo $card['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-outline-secondary" onclick="editCard(<?php echo $card['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="deleteCard(<?php echo $card['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Edit Card Modal -->
<div class="modal fade" id="editCardModal" tabindex="-1" aria-labelledby="editCardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editCardModalLabel">Edit Mock Credit Card</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editCardForm">
                    <input type="hidden" id="editCardId" name="id">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="editCardNumber" class="form-label">Card Number</label>
                            <input type="text" class="form-control" id="editCardNumber" name="card_number" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="editCardholderName" class="form-label">Cardholder Name</label>
                            <input type="text" class="form-control" id="editCardholderName" name="cardholder_name">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="editExpiryMonth" class="form-label">Expiry Month</label>
                            <input type="number" class="form-control" id="editExpiryMonth" name="expiry_month" min="1" max="12">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="editExpiryYear" class="form-label">Expiry Year</label>
                            <input type="number" class="form-control" id="editExpiryYear" name="expiry_year" min="2024" max="2035">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="editCvv" class="form-label">CVV</label>
                            <input type="text" class="form-control" id="editCvv" name="cvv" maxlength="4">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="editStatus" class="form-label">Status</label>
                            <select class="form-select" id="editStatus" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="blocked">Blocked</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="editBalance" class="form-label">Balance ($)</label>
                            <input type="number" class="form-control" id="editBalance" name="balance" step="0.01" min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="editCreditLimit" class="form-label">Credit Limit ($)</label>
                            <input type="number" class="form-control" id="editCreditLimit" name="credit_limit" min="0">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="updateCard()">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<script>
// Global variables
let currentGeneratedCard = null;

// Show/hide generator form
function showGeneratorForm() {
    document.getElementById('cardGeneratorForm').style.display = 'block';
    document.getElementById('cardGeneratorForm').scrollIntoView({ behavior: 'smooth' });
}

function hideGeneratorForm() {
    document.getElementById('cardGeneratorForm').style.display = 'none';
}

// Generate card
async function generateCard(event) {
    event.preventDefault();

    const formData = new FormData(event.target);
    const cardType = formData.get('card_type') || getRandomCardType();
    const isFraudulent = formData.get('is_fraudulent') === 'true';
    const creditLimit = parseFloat(formData.get('credit_limit')) || 10000;

    try {
        const response = await fetch('../../api/mock_credit_card_generator.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                card_type: cardType,
                is_fraudulent: isFraudulent,
                credit_limit: creditLimit
            })
        });

        const data = await response.json();

        if (data.success) {
            currentGeneratedCard = data.card;
            displayGeneratedCard(data.card);
            hideGeneratorForm();
        } else {
            alert('Error generating card: ' + (data.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Failed to generate card. Please try again.');
    }
}

// Generate fraudulent card
async function generateFraudulentCard() {
    try {
        const response = await fetch('../../api/mock_credit_card_generator.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                card_type: getRandomCardType(),
                is_fraudulent: true,
                credit_limit: Math.floor(Math.random() * 40000) + 10000
            })
        });

        const data = await response.json();

        if (data.success) {
            currentGeneratedCard = data.card;
            displayGeneratedCard(data.card);
        } else {
            alert('Error generating fraudulent card: ' + (data.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Failed to generate fraudulent card. Please try again.');
    }
}

// Display generated card
function displayGeneratedCard(card) {
    document.getElementById('cardNumberDisplay').textContent = formatCardNumber(card.card_number);
    document.getElementById('cardholderDisplay').textContent = card.cardholder_name.toUpperCase();
    document.getElementById('expiryDisplay').textContent = `${card.expiry_month.toString().padStart(2, '0')}/${card.expiry_year.toString().slice(-2)}`;
    document.getElementById('cvvDisplay').textContent = card.cvv;
    document.getElementById('balanceDisplay').textContent = `$${card.balance.toFixed(2)}`;
    document.getElementById('limitDisplay').textContent = `$${card.credit_limit.toFixed(2)}`;
    document.getElementById('riskScoreDisplay').textContent = `${(card.risk_score * 100).toFixed(1)}%`;

    // Update card type icon
    const iconElement = document.getElementById('cardTypeIcon');
    const cardType = card.card_type.toLowerCase();
    const iconClass = cardType === 'visa' ? 'fab fa-cc-visa text-primary' :
                     cardType === 'mastercard' ? 'fab fa-cc-mastercard text-danger' :
                     cardType === 'amex' ? 'fab fa-cc-amex text-blue' :
                     'fab fa-cc-discover text-orange';
    iconElement.innerHTML = `<i class="${iconClass} fa-2x"></i>`;

    // Show fraud alert if applicable
    const fraudAlert = document.getElementById('fraudAlert');
    if (card.is_fraudulent) {
        document.getElementById('fraudTypeDisplay').textContent = card.fraud_type || 'Unknown';
        fraudAlert.style.display = 'block';
    } else {
        fraudAlert.style.display = 'none';
    }

    document.getElementById('generatedCardDisplay').style.display = 'block';
    document.getElementById('generatedCardDisplay').scrollIntoView({ behavior: 'smooth' });
}

function hideGeneratedCard() {
    document.getElementById('generatedCardDisplay').style.display = 'none';
    currentGeneratedCard = null;
}

// Save card to database
async function saveCard() {
    if (!currentGeneratedCard) return;

    try {
        const response = await fetch('../../api/mock_credit_card_generator.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'save',
                card: currentGeneratedCard
            })
        });

        const data = await response.json();

        if (data.success) {
            alert('Card saved successfully!');
            hideGeneratedCard();
            location.reload();
        } else {
            alert('Error saving card: ' + (data.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Failed to save card. Please try again.');
    }
}

// Helper functions
function getRandomCardType() {
    const types = ['visa', 'mastercard', 'amex', 'discover'];
    return types[Math.floor(Math.random() * types.length)];
}

function formatCardNumber(number) {
    return number.replace(/(\d{4})(?=\d)/g, '$1 ');
}

// View card details
function viewCard(cardId) {
    window.open(`card_details.php?id=${cardId}`, '_blank');
}

// Edit card
async function editCard(cardId) {
    try {
        const response = await fetch(`../../api/mock_credit_card_generator.php?action=get&id=${cardId}`);
        const data = await response.json();

        if (data.success) {
            const card = data.card;
            document.getElementById('editCardId').value = card.id;
            document.getElementById('editCardNumber').value = card.card_number;
            document.getElementById('editCardholderName').value = card.cardholder_name;
            document.getElementById('editExpiryMonth').value = card.expiry_month;
            document.getElementById('editExpiryYear').value = card.expiry_year;
            document.getElementById('editCvv').value = card.cvv;
            document.getElementById('editStatus').value = card.status;
            document.getElementById('editBalance').value = card.balance;
            document.getElementById('editCreditLimit').value = card.credit_limit;

            const modal = new bootstrap.Modal(document.getElementById('editCardModal'));
            modal.show();
        } else {
            alert('Error loading card: ' + (data.error || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Failed to load card details. Please try again.');
    }
}

// Update card
async function updateCard() {
    const formData = new FormData(document.getElementById('editCardForm'));
    const cardData = Object.fromEntries(formData);

    try {
 