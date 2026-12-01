
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Pozos</title>
        <style>
                * {
                    box-sizing: border-box;
                }

                body {
                    font-family: 'Poppins', sans-serif;
                    background: linear-gradient(135deg, rgb(255, 188, 140), #a29bfe);

                    margin: 0;
                    padding: 2rem;

                    min-height: 100vh;
                }

                /* Conteneur général */
                .app-container {
                    width: 100%;
                    max-width: 1200px;
                    margin: 0 auto;
                }

                /* Titre */
                .app-header {
                    text-align: center;
                    margin-bottom: 2.5rem;
                }

                .app-header h1 {
                    font-size: clamp(2rem, 4vw, 3rem);
                    margin: 0;
                    color: #2d3436;
                }

                .app-header p {
                    margin-top: 0.5rem;
                    color: #444;
                    font-size: 1.1rem;
                }

                /* Grille des formulaires */
                .forms-grid {
                    display: grid;
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: 2rem;
                    align-items: start;
                }

                /* Cartes */
                .contact-form {
                    background-color: #ffffff;
                    border-radius: 16px;
                    padding: 2rem;

                    width: 100%;
                    min-width: 0;
                    margin: 0;

                    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
                    transition: transform 0.3s, box-shadow 0.3s;
                }

                .contact-form:hover {
                    transform: translateY(-4px);
                    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
                }

                /* Résultats */
                .result-card {
                    margin-top: 2rem;
                    overflow-wrap: anywhere;
                }

                /* Inputs */
                .contact-form input,
                .contact-form textarea {
                    width: 100%;
                    margin-top: 0.4rem;
                    padding: 0.9rem;

                    border: 1px solid #dfe6e9;
                    border-radius: 10px;

                    font-size: 1rem;
                    background-color: #f9fbfd;
                }

                /* Tablette et petits écrans */
                @media (max-width: 800px) {
                    body {
                        padding: 1.5rem;
                    }

                    .forms-grid {
                        grid-template-columns: 1fr;
                        gap: 1.5rem;
                    }

                    .contact-form {
                        padding: 1.75rem;
                    }

                    .result-card {
                        margin-top: 1.5rem;
                    }
                }

                /* Smartphone */
                @media (max-width: 480px) {
                    body {
                        padding: 1rem;
                    }

                    .app-header {
                        margin-bottom: 1.5rem;
                    }

                    .app-header p {
                        font-size: 1rem;
                    }

                    .contact-form {
                        padding: 1.25rem;
                        border-radius: 12px;
                    }

                    .contact-form h2 {
                        font-size: 1.25rem;
                    }

                    .contact-form button {
                        font-size: 1rem;
                        padding: 0.9rem;
                    }
                }

                .contact-form button {
                    margin-top: 1.8rem;
                    width: 100%;
                    padding: 1rem;
                    background-color: rgb(158, 9, 227);
                    border: none;
                    border-radius: 10px;
                    color: white;
                    font-size: 1.1rem;
                    font-weight: 600;
                    cursor: pointer;
                    transition: background-color 0.3s;
                }

                .contact-form button:hover {
                    background-color: rgb(156, 104, 0);
                }
            </style>
    </head>

    <body>
    <main class="app-container">
            <header class="app-header">
                <h1>Student Checking App</h1>
                <p>Gestion et recherche des étudiants</p>
            </header>

            <section class="forms-grid">
                <!-- Formulaire d'ajout -->
                <div class="contact-form">
                    <h2>Ajouter un étudiant</h2>

                    <form method="POST">
                        <label for="student_name">Nom :</label>
                        <input type="text" id="student_name" name="student_name" placeholder="Nom de l'étudiant" required>
                        <label for="student_age">Âge :</label>
                        <input type="number" id="student_age" name="student_age" min="1" max="120" placeholder="Âge" required>
                        <button type="submit" name="add_student">Ajouter</button>
                    </form>
                </div>
                <!-- Formulaire de recherche -->
                <div class="contact-form">
                    <h2>Rechercher un étudiant</h2>

                    <form method="POST">
                        <label for="search_name">Nom :</label>
                        <input type="text" id="search_name" name="search_name" placeholder="Nom de l'étudiant" required >
                        <button type="submit" name="search_student">Rechercher</button>
                    </form>
                </div>
            </section>

            <section class="contact-form result-card">
                <?php
                    $api_url = 'http://api_pozos:5000/pozos/api/v1.0';

                    $secret_file = '/run/secrets/api_ids';
                    $credentials = parse_ini_file($secret_file);
                    $username = $credentials['USERNAME'];
                    $password = $credentials['PASSWORD'];
                    $auth_header = "Authorization: Basic " . base64_encode("$username:$password");

                    // Ajouter un étudiant
                    if (isset($_POST['add_student'])) {
                        $name = trim($_POST['student_name']);
                        $age = (int) $_POST['student_age'];
                        $data = json_encode([
                            'name' => $name,
                            'age' => $age
                        ]);

                        $context = stream_context_create([
                            'http' => [
                                'method' => 'POST',
                                'header' => "Authorization: Basic " . base64_encode("$username:$password") . "\r\n" .
                                            "Content-Type: application/json\r\n",
                                'content' => $data,
                                'ignore_errors' => true
                            ]
                        ]);

                        $response = file_get_contents(
                            $api_url . '/students',
                            false,
                            $context
                        );

                        if ($response !== false) {
                            echo "<p>Étudiant ajouté.</p>";
                        } else {
                            echo "<p>Erreur lors de l'ajout.</p>";
                        }
                    }

                    
                    // Rechercher un étudiant
                    if (isset($_POST['search_student'])) {
                        $name = trim($_POST['search_name']);
                        $url = $api_url . '/get_student_ages/' . rawurlencode($name);

                        $context = stream_context_create([
                            'http' => [
                                'method' => 'GET',
                                'header' => $auth_header,
                                'ignore_errors' => true
                            ]
                        ]);

                        $response = file_get_contents($url, false, $context);

                        if ($response !== false) {
                            $result = json_decode($response, true);
                            if (isset($result['students']) && count($result['students']) > 0) {
                                echo "<h3>Élève(s) trouvé(s) :</h3>";
                                foreach ($result['students'] as $student) {
                                    echo "<p>Nom : " .
                                        htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') .
                                        " - Âge : " .
                                        htmlspecialchars((string) $student['age'], ENT_QUOTES, 'UTF-8') .
                                        " ans</p>";
                                }

                            } else {
                                echo "<p>Élève inexistant.</p>";
                            }

                        } else {
                            echo "<p>Erreur de communication avec l'API.</p>";
                        }
                    }
                ?>
            </section>
        </main>
    </body>
</html>
