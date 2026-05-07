<?php
session_start();

$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = [
        ['id' => 1, 'title' => 'The Great Gatsby', 'author' => 'F. Scott Fitzgerald', 'genre' => 'Fiction', 'year' => 1925, 'pages' => 218],
        ['id' => 2, 'title' => 'Sapiens', 'author' => 'Yuval Noah Harari', 'genre' => 'History', 'year' => 2011, 'pages' => 443],
        ['id' => 3, 'title' => 'Clean Code', 'author' => 'Robert C. Martin', 'genre' => 'Technology', 'year' => 2008, 'pages' => 464]
    ];
}

$books = &$_SESSION['books'];
$errors = [];
$submittedData = ['title' => '', 'author' => '', 'genre' => '', 'year' => '', 'pages' => ''];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $delete_id = (int)$_POST['delete_id'];
        $books = array_filter($books, function($book) use ($delete_id) {
            return $book['id'] !== $delete_id;
        });
        $books = array_values($books);
        $_SESSION["success"] = "Book deleted successfully.";
        header("Location: index.php");
        exit;
    }

    $submittedData = [
        'title' => htmlspecialchars(trim($_POST['title'] ?? '')),
        'author' => htmlspecialchars(trim($_POST['author'] ?? '')),
        'genre' => htmlspecialchars(trim($_POST['genre'] ?? '')),
        'year' => htmlspecialchars(trim($_POST['year'] ?? '')),
        'pages' => htmlspecialchars(trim($_POST['pages'] ?? ''))
    ];

    
    $titleLen = strlen($submittedData['title']);
    if (empty($submittedData['title'])) {
        $errors['title'] = "Title is required.";
    } elseif ($titleLen < 3 || $titleLen > 120) {
        $errors['title'] = "Title must be between 3 and 120 characters.";
    }

    if (empty($submittedData['author'])) {
        $errors['author'] = "Author is required.";
    } elseif (str_word_count($submittedData['author']) < 2) {
        $errors['author'] = "Author must contain at least two words.";
    }

    if (empty($submittedData['genre'])) {
        $errors['genre'] = "Genre is required.";
    } elseif (!in_array($submittedData['genre'], $genres)) {
        $errors['genre'] = "Please select a valid genre.";
    }

    $currentYear = (int)date("Y");
    if (empty($submittedData['year'])) {
        $errors['year'] = "Year is required.";
    } elseif (!preg_match('/^\d{4}$/', $submittedData['year']) || (int)$submittedData['year'] < 1000 || (int)$submittedData['year'] > $currentYear) {
        $errors['year'] = "Year must be a 4-digit integer between 1000 and $currentYear.";
    }

    if (empty($submittedData['pages'])) {
        $errors['pages'] = "Pages count is required.";
    } elseif ((int)$submittedData['pages'] <= 0) {
        $errors['pages'] = "Pages must be a positive integer.";
    }

    if (empty($errors)) {
        if (!empty($_POST['edit_id'])) {
            $edit_id = (int)$_POST['edit_id'];
            foreach ($books as &$book) {
                if ($book['id'] === $edit_id) {
                    $book['title'] = $submittedData['title'];
                    $book['author'] = $submittedData['author'];
                    $book['genre'] = $submittedData['genre'];
                    $book['year'] = (int)$submittedData['year'];
                    $book['pages'] = (int)$submittedData['pages'];
                    break;
                }
            }
            $_SESSION["success"] = "Book updated successfully.";
        } else {
            $maxId = 0;
            foreach ($books as $book) {
                if ($book['id'] > $maxId) {
                    $maxId = $book['id'];
                }
            }
            $books[] = [
                'id' => $maxId + 1,
                'title' => $submittedData['title'],
                'author' => $submittedData['author'],
                'genre' => $submittedData['genre'],
                'year' => (int)$submittedData['year'],
                'pages' => (int)$submittedData['pages']
            ];
            $_SESSION["success"] = "Book added successfully.";
        }
        
        header("Location: index.php");
        exit;
    }
}

$edit_id = '';
$isEditMode = false;
if (isset($_GET['edit_id']) && empty($_POST)) {
    $edit_id = (int)$_GET['edit_id'];
    foreach ($books as $book) {
        if ($book['id'] === $edit_id) {
            $submittedData = $book;
            $isEditMode = true;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Book Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <h2 class="mb-4">Personal Book Library</h2>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><?= $isEditMode ? 'Update Book' : 'Add New Book' ?></h5>
                        
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">Please fix the validation errors below.</div>
                        <?php endif; ?>

                        <form method="POST" action="index.php">
                            <?php if ($isEditMode): ?>
                                <input type="hidden" name="edit_id" value="<?= htmlspecialchars($edit_id) ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="title" class="form-label">Title</label>
                                <input type="text" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" id="title" name="title" value="<?= htmlspecialchars($submittedData['title']) ?>">
                                <?php if (isset($errors['title'])): ?>
                                    <div class="invalid-feedback"><?= $errors['title'] ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="author" class="form-label">Author</label>
                                <input type="text" class="form-control <?= isset($errors['author']) ? 'is-invalid' : '' ?>" id="author" name="author" value="<?= htmlspecialchars($submittedData['author']) ?>">
                                <?php if (isset($errors['author'])): ?>
                                    <div class="invalid-feedback"><?= $errors['author'] ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="genre" class="form-label">Genre</label>
                                <select class="form-control <?= isset($errors['genre']) ? 'is-invalid' : '' ?>" id="genre" name="genre">
                                    <option value="">Select Genre...</option>
                                    <?php foreach ($genres as $genre): ?>
                                        <option value="<?= htmlspecialchars($genre) ?>" <?= $submittedData['genre'] === $genre ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($genre) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['genre'])): ?>
                                    <div class="invalid-feedback"><?= $errors['genre'] ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="year" class="form-label">Year</label>
                                <input type="number" class="form-control <?= isset($errors['year']) ? 'is-invalid' : '' ?>" id="year" name="year" value="<?= htmlspecialchars($submittedData['year']) ?>">
                                <?php if (isset($errors['year'])): ?>
                                    <div class="invalid-feedback"><?= $errors['year'] ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="pages" class="form-label">Pages</label>
                                <input type="number" class="form-control <?= isset($errors['pages']) ? 'is-invalid' : '' ?>" id="pages" name="pages" value="<?= htmlspecialchars($submittedData['pages']) ?>">
                                <?php if (isset($errors['pages'])): ?>
                                    <div class="invalid-feedback"><?= $errors['pages'] ?></div>
                                <?php endif; ?>
                            </div>

                            <button type="submit" class="btn btn-primary w-100"><?= $isEditMode ? 'Update Book' : 'Add Book' ?></button>
                            <?php if ($isEditMode): ?>
                                <a href="index.php" class="btn btn-secondary w-100 mt-2">Cancel Edit</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-body table-responsive">
                        <table class="table table-striped table-hover table-bordered mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>id</th>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>Genre</th>
                                    <th>Year</th>
                                    <th>Pages</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($books as $book): ?>
                                <tr>
                                    <td><?= htmlspecialchars($book['id']) ?></td>
                                    <td><?= htmlspecialchars($book['title']) ?></td>
                                    <td><?= htmlspecialchars($book['author']) ?></td>
                                    <td><?= htmlspecialchars($book['genre']) ?></td>
                                    <td><?= htmlspecialchars($book['year']) ?></td>
                                    <td><?= htmlspecialchars($book['pages']) ?></td>
                                    <td>
                                        <a href="?edit_id=<?= htmlspecialchars($book['id']) ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $book['id'] ?>">Delete</button>
                                        
                                        <div class="modal fade" id="deleteModal<?= $book['id'] ?>" tabindex="-1" aria-hidden="true">
                                          <div class="modal-dialog">
                                            <div class="modal-content">
                                              <div class="modal-header">
                                                <h5 class="modal-title">Confirm Delete</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                              </div>
                                              <div class="modal-body">
                                                Are you sure you want to delete "<strong><?= htmlspecialchars($book['title']) ?></strong>"?
                                              </div>
                                              <div class="modal-footer">
                                                <form method="POST" action="index.php">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="delete_id" value="<?= $book['id'] ?>">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-danger">Yes, Delete</button>
                                                </form>
                                              </div>
                                            </div>
                                          </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($books)): ?>
                                <tr><td colspan="7" class="text-center text-muted">No books found in the library.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>