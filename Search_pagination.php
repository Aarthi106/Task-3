<?php
include 'dbcon.php'; // your DB connection file

// Number of posts per page
$limit = 5;

// Get current page from URL, default is 1
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Search query
$search = isset($_GET['search']) ? $_GET['search'] : "";

// SQL for counting total posts
if ($search) {
    $countQuery = $conn->prepare("SELECT COUNT(*) as total FROM posts WHERE title LIKE ? OR content LIKE ?");
    $searchParam = "%" . $search . "%";
    $countQuery->bind_param("ss", $searchParam, $searchParam);
} else {
    $countQuery = $conn->prepare("SELECT COUNT(*) as total FROM posts");
}
$countQuery->execute();
$countResult = $countQuery->get_result()->fetch_assoc();
$totalPosts = $countResult['total'];
$totalPages = ceil($totalPosts / $limit);

// SQL for fetching posts with search + pagination
if ($search) {
    $stmt = $conn->prepare("SELECT * FROM posts WHERE title LIKE ? OR content LIKE ? ORDER BY created_at DESC LIMIT ?, ?");
    $stmt->bind_param("ssii", $searchParam, $searchParam, $start, $limit);
} else {
    $stmt = $conn->prepare("SELECT * FROM posts ORDER BY created_at DESC LIMIT ?, ?");
    $stmt->bind_param("ii", $start, $limit);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search & Pagination</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2 class="heading">Posts</h2>

    <!-- Search Form -->
    <form class="search-form" method="GET" action="" id="searchForm">
        <input type="text" name="search" id="searchInput" placeholder="Search posts..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" id="searchBtn">Search</button>
    </form>

    <!-- Display Posts -->
    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="card">
                <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                <p><?php echo htmlspecialchars(substr($row['content'], 0, 150)) . '...'; ?></p>
                <span class="date">Posted on <?php echo $row['created_at']; ?></span>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="no-result">No posts found.</p>
    <?php endif; ?>

    <!-- Pagination -->
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page-1; ?>&search=<?php echo $search; ?>" class="page-link">Previous</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>" 
               class="page-link <?php if ($i == $page) echo 'active'; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="?page=<?php echo $page+1; ?>&search=<?php echo $search; ?>" class="page-link">Next</a>
        <?php endif; ?>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>