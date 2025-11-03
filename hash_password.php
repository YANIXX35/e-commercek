<?php
$password = '123'; // Remplacez par le mot de passe souhaité
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Générateur de Hash de Mot de Passe</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
        }
        h1 {
            color: #667eea;
            text-align: center;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }
        input[type="text"]:focus, input[type="password"]:focus {
            border-color: #667eea;
            outline: none;
        }
        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        button:hover {
            transform: translateY(-2px);
        }
        .result {
            margin-top: 30px;
            padding: 20px;
            background: #f3f4f6;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        .result h3 {
            color: #667eea;
            margin-top: 0;
        }
        .hash-output {
            background: white;
            padding: 15px;
            border-radius: 5px;
            word-break: break-all;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            color: #1f2937;
            border: 1px solid #d1d5db;
        }
        .copy-btn {
            margin-top: 10px;
            width: auto;
            padding: 8px 20px;
            background: #10b981;
        }
        .copy-btn:hover {
            background: #059669;
        }
        .info {
            background: #dbeafe;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            border-left: 4px solid #3b82f6;
        }
        .info p {
            margin: 5px 0;
            color: #1e40af;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1> Générateur de Hash de Mot de Passe</h1>
        
        <form method="post">
            <div class="form-group">
                <label for="password">Entrez le mot de passe à hasher :</label>
                <input type="password" id="password" name="password" required placeholder="Votre mot de passe">
            </div>
            <div class="form-group">
                <label for="password_confirm">Confirmez le mot de passe :</label>
                <input type="password" id="password_confirm" name="password_confirm" required placeholder="Confirmez votre mot de passe">
            </div>
            <button type="submit" name="generate">Générer le Hash</button>
        </form>

        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
            $password = $_POST['password'] ?? '';
            $password_confirm = $_POST['password_confirm'] ?? '';
            
            if ($password === $password_confirm && !empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                echo '<div class="result">';
                echo '<h3> Hash généré avec succès !</h3>';
                echo '<div class="hash-output" id="hashOutput">' . htmlspecialchars($hash) . '</div>';
                echo '<button class="copy-btn" onclick="copyHash()"> Copier le Hash</button>';
                echo '</div>';
                
                echo '<div class="info">';
                echo '<p><strong>Instructions :</strong></p>';
                echo '<p>1. Copiez le hash ci-dessus</p>';
                echo '<p>2. Utilisez-le dans votre requête SQL INSERT</p>';
                echo '<p>3. Exemple : INSERT INTO users (username, email, password, role) VALUES (\'admin\', \'admin@example.com\', \'' . htmlspecialchars($hash) . '\', \'admin\');</p>';
                echo '</div>';
            } else {
                echo '<div class="result" style="border-left-color: #ef4444; background: #fee2e2;">';
                echo '<h3 style="color: #dc2626;"> Erreur</h3>';
                echo '<p style="color: #991b1b;">Les mots de passe ne correspondent pas ou sont vides.</p>';
                echo '</div>';
            }
        }
        ?>
    </div>

    <script>
        function copyHash() {
            const hashText = document.getElementById('hashOutput').textContent;
            navigator.clipboard.writeText(hashText).then(function() {
                alert(' Hash copié dans le presse-papiers !');
            }, function(err) {
                alert(' Erreur lors de la copie : ' + err);
            });
        }
    </script>
</body>
</html>