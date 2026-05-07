<?php
session_start();

// =========================
// Books Array
// =========================
$books = [
    [
        "id" => 1,
        "title" => "Clean Code",
        "author" => "Robert Martin",
        "genre" => "Technology",
        "year" => 2008,
        "pages" => 464
    ],
    [
        "id" => 2,
        "title" => "Sapiens",
        "author" => "Yuval Noah Harari",
        "genre" => "History",
        "year" => 2011,
        "pages" => 443
    ],
    [
        "id" => 3,
        "title" => "1984",
        "author" => "George Orwell",
        "genre" => "Fiction",
        "year" => 1949,
        "pages" => 328
    ]
];

// =========================
// Genres Array
// =========================
$genres = [
    "Fiction",
    "Non-Fiction",
    "Science",
    "History",
    "Biography",
    "Technology"
];

// =========================
// Errors Array
// =========================
$errors = [];

// =========================
// Submitted Form Data
// =========================
$submittedData = [];
// =========================
// Form Handling
// =========================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // تنظيف البيانات
    $title = htmlspecialchars(trim($_POST["title"] ?? ""));
    $author = htmlspecialchars(trim($_POST["author"] ?? ""));
    $genre = htmlspecialchars(trim($_POST["genre"] ?? ""));
    $year = htmlspecialchars(trim($_POST["year"] ?? ""));
    $pages = htmlspecialchars(trim($_POST["pages"] ?? ""));

    // حفظ البيانات لإعادة تعبئة الفورم
    $submittedData = [
        "title" => $title,
        "author" => $author,
        "genre" => $genre,
        "year" => $year,
        "pages" => $pages
    ];

    // =========================
    // Validation
    // =========================

    // Title Validation
    if (empty($title)) {

        $errors["title"] = "Title is required.";

    } elseif (strlen($title) < 3 || strlen($title) > 120) {

        $errors["title"] = "Title must be between 3 and 120 characters.";
    }

    // Author Validation
    if (empty($author)) {

        $errors["author"] = "Author is required.";

    } elseif (str_word_count($author) < 2) {

        $errors["author"] = "Author must contain at least two words.";
    }

    // Genre Validation
    if (empty($genre)) {

        $errors["genre"] = "Genre is required.";

    } elseif (!in_array($genre, $genres)) {

        $errors["genre"] = "Invalid genre selected.";
    }

    // Year Validation
    $currentYear = date("Y");

    if (empty($year)) {

        $errors["year"] = "Year is required.";

    } elseif (
        !is_numeric($year) ||
        strlen($year) != 4 ||
        $year < 1000 ||
        $year > $currentYear
    ) {

        $errors["year"] = "Year must be between 1000 and $currentYear.";
    }

    // Pages Validation
    if (empty($pages)) {

        $errors["pages"] = "Pages are required.";

    } elseif (!is_numeric($pages) || $pages <= 0) {

        $errors["pages"] = "Pages must be a positive number.";
    }

    // =========================
    // Add Book If No Errors
    // =========================

    if (empty($errors)) {

        // إيجاد أكبر ID
        $maxId = 0;

        foreach ($books as $book) {

            if ($book["id"] > $maxId) {

                $maxId = $book["id"];
            }
        }

        // إنشاء الكتاب الجديد
        $newBook = [
            "id" => $maxId + 1,
            "title" => $title,
            "author" => $author,
            "genre" => $genre,
            "year" => (int)$year,
            "pages" => (int)$pages
        ];

        // إضافة الكتاب
        $books[] = $newBook;

        // رسالة نجاح
        $_SESSION["success"] = "Book added successfully.";

        // تفريغ الفورم
        $submittedData = [];

        // منع إعادة الإرسال
        header("Location: index.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <title>Book Library</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet">
</head>

<body>

    <div class="container mt-5">

        <div class="row">

            <!-- =========================
                 Form Section
            ========================== -->
            <div class="col-md-4">

                <h3 class="mb-4">Add Book</h3>

<!-- Success Message -->
<?php if (isset($_SESSION["success"])): ?>

    <div class="alert alert-success alert-dismissible fade show">

        <?php
        echo $_SESSION["success"];
        unset($_SESSION["success"]);
        ?>

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert">
        </button>

    </div>

<?php endif; ?>

<!-- Error Alert -->
<?php if (!empty($errors)): ?>

    <div class="alert alert-danger">
        Please fix the errors below.
    </div>

<?php endif; ?>

<form method="POST">

    <!-- Title -->
    <div class="mb-3">

        <label class="form-label">Title</label>

        <input
            type="text"
            name="title"
            class="form-control <?php echo isset($errors["title"]) ? 'is-invalid' : ''; ?>"
            value="<?php echo htmlspecialchars($submittedData["title"] ?? ""); ?>">

        <div class="invalid-feedback">
            <?php echo $errors["title"] ?? ""; ?>
        </div>

    </div>

    <!-- Author -->
    <div class="mb-3">

        <label class="form-label">Author</label>

        <input
            type="text"
            name="author"
            class="form-control <?php echo isset($errors["author"]) ? 'is-invalid' : ''; ?>"
            value="<?php echo htmlspecialchars($submittedData["author"] ?? ""); ?>">

        <div class="invalid-feedback">
            <?php echo $errors["author"] ?? ""; ?>
        </div>

    </div>

    <!-- Genre -->
    <div class="mb-3">

        <label class="form-label">Genre</label>

        <select
            name="genre"
            class="form-control <?php echo isset($errors["genre"]) ? 'is-invalid' : ''; ?>">

            <option value="">Select Genre</option>

            <?php foreach ($genres as $g): ?>

                <option
                    value="<?php echo $g; ?>"
                    <?php echo (($submittedData["genre"] ?? "") === $g) ? 'selected' : ''; ?>>

                    <?php echo $g; ?>

                </option>

            <?php endforeach; ?>

        </select>

        <div class="invalid-feedback">
            <?php echo $errors["genre"] ?? ""; ?>
        </div>

    </div>

    <!-- Year -->
    <div class="mb-3">

        <label class="form-label">Year</label>

        <input
            type="text"
            name="year"
            class="form-control <?php echo isset($errors["year"]) ? 'is-invalid' : ''; ?>"
            value="<?php echo htmlspecialchars($submittedData["year"] ?? ""); ?>">

        <div class="invalid-feedback">
            <?php echo $errors["year"] ?? ""; ?>
        </div>

    </div>

    <!-- Pages -->
    <div class="mb-3">

        <label class="form-label">Pages</label>

        <input
            type="text"
            name="pages"
            class="form-control <?php echo isset($errors["pages"]) ? 'is-invalid' : ''; ?>"
            value="<?php echo htmlspecialchars($submittedData["pages"] ?? ""); ?>">

        <div class="invalid-feedback">
            <?php echo $errors["pages"] ?? ""; ?>
        </div>

    </div>

    <button type="submit" class="btn btn-primary w-100">
        Add Book
    </button>

</form>

            </div>

            <!-- =========================
                 Table Section
            ========================== -->
            <div class="col-md-8">

                <table class="table table-striped table-hover table-bordered">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Genre</th>
                            <th>Year</th>
                            <th>Pages</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($books as $book): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($book["id"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($book["title"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($book["author"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($book["genre"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($book["year"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($book["pages"]); ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>