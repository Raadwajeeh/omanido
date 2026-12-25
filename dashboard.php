<?php
session_start();
include 'includes/db.php';

if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true){
    header("location: index.php");
    exit;
}

$userId = $_SESSION['user']['id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Maakt geld over binnen één databasetransactie.
 * Geeft een foutmelding terug, of null als het gelukt is.
 */
function transferMoney(PDO $pdo, int $senderId, string $receiverName, float $amount, string $description): ?string
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT id FROM user WHERE username = ?");
        $stmt->execute([$receiverName]);
        $receiverId = $stmt->fetchColumn();

        $error = null;
        if ($receiverId === false) {
            $error = "Deze gebruiker bestaat niet";
        } elseif ((int) $receiverId === $senderId) {
            $error = "Je kunt geen geld naar jezelf overmaken";
        } else {
            // De voorwaarde op balance voorkomt dat het saldo negatief wordt.
            $stmt = $pdo->prepare("UPDATE user SET balance = balance - ? WHERE id = ? AND balance >= ?");
            $stmt->execute([$amount, $senderId, $amount]);
            if ($stmt->rowCount() !== 1) {
                $error = "Je hebt niet genoeg saldo om dit bedrag over te maken";
            }
        }

        if ($error !== null) {
            $pdo->rollBack();
            return $error;
        }

        $stmt = $pdo->prepare("UPDATE user SET balance = balance + ? WHERE id = ?");
        $stmt->execute([$amount, $receiverId]);

        $stmt = $pdo->prepare("INSERT INTO transaction (sender, receiver, amount, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$senderId, $receiverId, $amount, $description]);

        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Formulier "Geld Overmaken" verwerken
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token = $_POST['csrf_token'] ?? '';
    $receiver = trim($_POST['ontvanger'] ?? '');
    $amount = $_POST['bedrag'] ?? '';
    $description = trim($_POST['omschrijving'] ?? '');

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Ongeldig verzoek, probeer het opnieuw";
    } elseif (!is_numeric($amount) || round((float) $amount, 2) <= 0) {
        $error = "Bedrag moet een positief getal zijn";
    } elseif ($description === '' || mb_strlen($description) > 500) {
        $error = "Omschrijving is verplicht en mag maximaal 500 tekens bevatten";
    } else {
        $error = transferMoney($pdo, (int) $userId, $receiver, round((float) $amount, 2), $description);
        if ($error === null) {
            $success = "Het bedrag is succesvol overgemaakt";
        }
    }
}

// Haal het saldo van de ingelogde gebruiker op
$stmt = $pdo->prepare("SELECT balance FROM user WHERE id = ?");
$stmt->execute([$userId]);
$saldo = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Omanido</title>
    <!-- Voeg Tailwind CSS toe via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include 'includes/header.php'; ?>

    <div class="container mx-auto p-4">
        <div class="flex flex-wrap -mx-2">
            <!-- Saldo Kaart -->
            <div class="w-full md:w-1/3 px-2 mb-4">
                <div class="bg-white p-6 rounded-lg shadow-md h-full flex flex-col justify-between">
                    <div>
                        <h3 class="font-bold text-xl mb-2">Mijn Saldo</h3>
                        <p class="text-sm text-gray-600 mb-4">Actueel Beschikbaar Saldo</p>
                    </div>
                    <p class="text-4xl font-bold mb-4 <?php echo $saldo >= 0 ? 'text-green-500' : 'text-red-500'; ?> self-center">
                        €<?php echo number_format($saldo, 2, ',', '.'); ?>
                    </p>
                    <div class="text-center">
                        <a href="transacties.php?id=<?= $_SESSION['user']['id'] ?>" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                            Transactieoverzicht
                        </a>
                    </div>
                </div>
            </div>


            <!-- Overdrachtsformulier Kaart -->
            <div class="w-full md:w-2/3 px-2 mb-4">
                <div class="bg-white p-6 rounded-lg shadow-md h-full"> <!-- Verhoogde padding van p-4 naar p-6 -->
                    <h3 class="font-bold text-xl mb-4">Geld Overmaken</h3>
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div class="mb-4">
                            <label for="ontvanger" class="block text-sm font-medium text-gray-700">Ontvanger:</label>
                            <input type="text" id="ontvanger" name="ontvanger" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3">
                        </div>
                        <div class="mb-4">
                            <label for="bedrag" class="block text-sm font-medium text-gray-700">Bedrag(€):</label>
                            <input type="number" id="bedrag" name="bedrag" step="0.01" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3">
                        </div>
                        <div class="mb-4">
                            <label for="omschrijving" class="block text-sm font-medium text-gray-700">Omschrijving:</label>
                            <input type="text" id="omschrijving" name="omschrijving" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3">
                        </div>
                        <input type="submit" value="Overmaken" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded hover:bg-blue-700 focus:outline-none focus:shadow-outline">
                        <?php
                            if(isset($error)) {
                                echo '<p class="text-red-500 text-sm mt-2">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</p>';
                            }
                            if(isset($success)) {
                                echo '<p class="text-green-500 text-sm mt-2">' . $success . '</p>';
                            }
                        ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 