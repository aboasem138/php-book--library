<?php
session_start();

// 1. تعريف الأصناف المسموحة [cite: 21]
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

// 2. تهيئة مصفوفة الكتب في السيشن إذا لم تكن موجودة [cite: 19, 20]
if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = [
        ["id" => 1, "title" => "Clean Code", "author" => "Robert Martin", "genre" => "Technology", "year" => 2008, "pages" => 464],
        ["id" => 2, "title" => "Sapiens", "author" => "Yuval Noah Harari", "genre" => "History", "year" => 2011, "pages" => 443],
        ["id" => 3, "title" => "1984", "author" => "George Orwell", "genre" => "Fiction", "year" => 1949, "pages" => 328]
    ];
}

$errors = [];
$submittedData = [];
$editMode = false;

// --- معالجة الحذف [cite: 64, 65] ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $deleteId = (int)$_POST['book_id'];
    $_SESSION['books'] = array_filter($_SESSION['books'], fn($b) => $b['id'] !== $deleteId);
    $_SESSION['books'] = array_values($_SESSION['books']); // إعادة الفهرسة [cite: 65]
    $_SESSION["success"] = "Book deleted successfully.";
    header("Location: index.php");
    exit;
}

// --- معالجة التعديل (تحميل البيانات للفورم) [cite: 62, 63] ---
if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    foreach ($_SESSION['books'] as $book) {
        if ($book['id'] === $editId) {
            $submittedData = $book;
            $editMode = true;
            break;
        }
    }
}

// --- معالجة الإرسال (إضافة أو تحديث) [cite: 28] ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST['action'])) {
    // التطهير [cite: 31]
    $title = htmlspecialchars(trim($_POST["title"] ?? ""));
    $author = htmlspecialchars(trim($_POST["author"] ?? ""));
    $genre = htmlspecialchars(trim($_POST["genre"] ?? ""));
    $year = (int)($_POST["year"] ?? 0);
    $pages = (int)($_POST["pages"] ?? 0);

    $submittedData = ["title" => $title, "author" => $author, "genre" => $genre, "year" => $year, "pages" => $pages];

    // التحقق من الشروط [cite: 32, 33, 34, 35, 37]
    if (strlen($title) < 3 || strlen($title) > 120) $errors["title"] = "Title must be 3-120 chars.";
    if (count(explode(' ', $author)) < 2) $errors["author"] = "Author must have at least two words.";
    if (!in_array($genre, $genres)) $errors["genre"] = "Invalid genre.";
    if ($year < 1000 || $year > (int)date("Y")) $errors["year"] = "Invalid year.";
    if ($pages <= 0) $errors["pages"] = "Pages must be positive.";

    if (empty($errors)) {
        if (isset($_POST['edit_id_active']) && !empty($_POST['edit_id_active'])) {
            // تحديث كتاب موجود
            foreach ($_SESSION['books'] as &$book) {
                if ($book['id'] == $_POST['edit_id_active']) {
                    $book = array_merge($book, $submittedData);
                    break;
                }
            }
            $_SESSION["success"] = "Book updated successfully.";
        } else {
            // إضافة كتاب جديد وتوليد ID [cite: 25, 26, 40]
            $maxId = 0;
            foreach ($_SESSION['books'] as $b) { if ($b['id'] > $maxId) $maxId = $b['id']; }
            $newData = array_merge(["id" => $maxId + 1], $submittedData);
            $_SESSION['books'][] = $newData;
            $_SESSION["success"] = "Book added successfully.";
        }
        header("Location: index.php"); // منع إعادة الإرسال [cite: 41, 195]
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>PHP Book Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-4">
                <div class="card card-body shadow-sm">
                    <h3><?php echo $editMode ? "Update Book" : "Add New Book"; ?></h3>

                    <?php if (!empty($errors)): ?>
                    [cite_start]<div class="alert alert-danger">Please fix errors. [cite: 44]</div>
                    <?php endif; ?>

                    <form method="POST">
                        <?php if($editMode): ?>
                        <input type="hidden" name="edit_id_active" value="<?php echo $submittedData['id']; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" name="title"
                                class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>"
                                value="<?php echo htmlspecialchars($submittedData['title'] ?? ''); ?>">
                            <div class="invalid-feedback"><?php echo $errors['title'] ?? ''; ?></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Author</label>
                            <input type="text" name="author"
                                class="form-control <?php echo isset($errors['author']) ? 'is-invalid' : ''; ?>"
                                value="<?php echo htmlspecialchars($submittedData['author'] ?? ''); ?>">
                            <div class="invalid-feedback"><?php echo $errors['author'] ?? ''; ?></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Genre</label>
                            <select name="genre"
                                class="form-select <?php echo isset($errors['genre']) ? 'is-invalid' : ''; ?>">
                                <option value="">Choose...</option>
                                <?php foreach ($genres as $g): ?>
                                <option value="<?php echo $g; ?>"
                                    <?php echo (($submittedData['genre'] ?? '') === $g) ? 'selected' : ''; ?>>
                                    <?php echo $g; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Year</label>
                                <input type="number" name="year"
                                    class="form-control <?php echo isset($errors['year']) ? 'is-invalid' : ''; ?>"
                                    value="<?php echo $submittedData['year'] ?? ''; ?>">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Pages</label>
                                <input type="number" name="pages"
                                    class="form-control <?php echo isset($errors['pages']) ? 'is-invalid' : ''; ?>"
                                    value="<?php echo $submittedData['pages'] ?? ''; ?>">
                            </div>
                        </div>

                        <button type="submit"
                            class="btn <?php echo $editMode ? 'btn-warning' : 'btn-primary'; ?> w-100">
                            <?php echo $editMode ? "Update Book" : "Add Book"; ?>
                        </button>
                        <?php if($editMode): ?> <a href="index.php" class="btn btn-link w-100 mt-2">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="col-md-8">
                <?php if (isset($_SESSION["success"])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $_SESSION["success"]; unset($_SESSION["success"]); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <table class="table table-striped table-hover table-bordered bg-white shadow-sm">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Genre</th>
                            <th>Year</th>
                            <th>Pages</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($_SESSION['books'] as $book): ?>
                        <tr>
                            <td><?php echo $book['id']; ?></td>
                            <td><?php echo htmlspecialchars($book['title']); ?></td>
                            <td><?php echo htmlspecialchars($book['author']); ?></td>
                            <td><span class="badge bg-info text-dark"><?php echo $book['genre']; ?></span></td>
                            <td><?php echo $book['year']; ?></td>
                            <td><?php echo $book['pages']; ?></td>
                            <td>
                                <a href="?edit_id=<?php echo $book['id']; ?>"
                                    class="btn btn-sm btn-outline-primary">Edit</a>
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                                    data-bs-target="#deleteModal<?php echo $book['id']; ?>">Delete</button>

                                <div class="modal fade" id="deleteModal<?php echo $book['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5>Confirm Delete</h5><button type="button" class="btn-close"
                                                    data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">Are you sure you want to delete
                                                "<?php echo htmlspecialchars($book['title']); ?>"?</div>
                                            <div class="modal-footer">
                                                <form method="POST">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="book_id"
                                                        value="<?php echo $book['id']; ?>">
                                                    <button type="submit" class="btn btn-danger">Yes, Delete</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>