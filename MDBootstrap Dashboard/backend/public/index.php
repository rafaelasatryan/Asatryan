<?php

require __DIR__ . "/../vendor/autoload.php";

$app = new Silex\Application();

function connectToDatabase(): PDO
{
    return new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=analytics_dashboard;charset=utf8mb4",
        getenv("DASHBOARD_DB_USER") ?: "root",
        (string) getenv("DASHBOARD_DB_PASSWORD"),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
}

$app->get("/api/visits", function () use ($app) {
    $pdo = connectToDatabase();
    $totalVisits = $pdo->query("SELECT COUNT(*) FROM visits")->fetchColumn();
    return $app->json(["totalVisits" => (int) $totalVisits]);
});

$app->get("/api/comments/new", function () use ($app) {
    $pdo = connectToDatabase();
    $newComments = $pdo
        ->query(
            "SELECT COUNT(*)
    FROM comments
    WHERE created_at BETWEEN NOW() - INTERVAL 30 DAY AND NOW()",
        )
        ->fetchColumn();

    return $app->json(["newComments" => (int) $newComments]);
});

$app->get("/api/sales/summary", function () use ($app) {
    $pdo = connectToDatabase();
    $sales = $pdo
        ->query(
            "SELECT
         COUNT(DISTINCT o.id) AS purchases,
         COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue
     FROM orders AS o
     LEFT JOIN order_items AS oi ON oi.order_id = o.id
     WHERE o.status = 'paid'
        AND o.paid_at BETWEEN CURDATE() - INTERVAL 6 DAY AND NOW()",
        )
        ->fetch(PDO::FETCH_ASSOC);

    return $app->json([
        "purchases" => (int) $sales["purchases"],
        "revenue" => (float) $sales["revenue"],
    ]);
});

$app->get("/api/sales/daily", function () use ($app) {
    $pdo = connectToDatabase();
    $sql = "
        WITH RECURSIVE calendar AS (
            SELECT CURDATE() - INTERVAL 6 DAY AS sales_date
            UNION ALL
            SELECT sales_date + INTERVAL 1 DAY
            FROM calendar
            WHERE sales_date < CURDATE()
        )
        SELECT
            c.sales_date,
            COUNT(DISTINCT o.id) AS purchases,
            COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue
        FROM calendar AS c
        LEFT JOIN orders AS o
             ON o.status = 'paid'
            AND o.paid_at >= c.sales_date
            AND o.paid_at < c.sales_date + INTERVAL 1 DAY
            AND o.paid_at <= NOW()
        LEFT JOIN order_items AS oi ON oi.order_id = o.id
        GROUP BY c.sales_date
        ORDER BY c.sales_date
     ";

    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $points = [];

    foreach ($rows as $row) {
        $points[] = [
            "day" => $row["sales_date"],
            "purchases" => (int) $row["purchases"],
            "revenue" => (float) $row["revenue"],
        ];
    }

    return $app->json(["points" => $points]);
});

$app->get("/api/sales/kpis", function () use ($app) {
    $pdo = connectToDatabase();

    $sql = "
    WITH periods AS (
        SELECT
            'current' AS period_name,
            CURDATE() - INTERVAL 6 DAY AS start_at,
            CURDATE() + INTERVAL 1 DAY AS end_at
        UNION ALL
        SELECT
            'previous',
            CURDATE() - INTERVAL 13 DAY,
            CURDATE() - INTERVAL 6 DAY
    )
    SELECT
        p.period_name,
        (
            SELECT COUNT(*)
            FROM product_views AS pv
            WHERE pv.viewed_at >= p.start_at
                AND pv.viewed_at < p.end_at
                AND pv.viewed_at <= NOW()
        ) AS productViews,
        COUNT(DISTINCT o.id) AS purchases,
        COALESCE(SUM(oi.quantity), 0) AS quantity,
        COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue,
        ROUND(
            SUM(oi.quantity * oi.unit_price) / NULLIF(SUM(oi.quantity), 0),
            2
        ) AS averagePrice
        FROM periods AS p
        LEFT JOIN orders AS o
            ON o.status = 'paid'
            AND o.paid_at >= p.start_at
            AND o.paid_at < p.end_at
            AND o.paid_at <= NOW()
        LEFT JOIN order_items AS oi ON oi.order_id = o.id
        GROUP BY p.period_name, p.start_at, p.end_at
        ORDER BY p.start_at DESC
    ";

    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $kpis = [];

    foreach ($rows as $row) {
        $averagePrice = $row["averagePrice"];

        $kpis[$row["period_name"]] = [
            "productViews" => (int) $row["productViews"],
            "purchases" => (int) $row["purchases"],
            "quantity" => (int) $row["quantity"],
            "revenue" => (float) $row["revenue"],
            "averagePrice" =>
                $averagePrice === null ? null : (float) $averagePrice,
        ];
    }

    return $app->json($kpis);
});

$app->get("/api/posts/new", function () use ($app) {
    $pdo = connectToDatabase();
    $newPosts = $pdo
        ->query(
            "SELECT COUNT(*)
         FROM posts
         WHERE status = 'published'
           AND published_at BETWEEN NOW() - INTERVAL 30 DAY AND NOW()",
        )
        ->fetchColumn();

    return $app->json(["newPosts" => (int) $newPosts]);
});

$app->get("/api/traffic/bounce-rate", function () use ($app) {
    $pdo = connectToDatabase();
    $bounceRate = $pdo
        ->query(
            "SELECT ROUND(
            100.0 * COUNT(CASE WHEN page_views = 1 THEN 1 END)
            / NULLIF(COUNT(*), 0),
            2
         )
         FROM visits
         WHERE started_at BETWEEN NOW() - INTERVAL 30 DAY AND NOW()",
        )
        ->fetchColumn();

    return $app->json([
        "bounceRate" => $bounceRate === null ? null : (float) $bounceRate,
    ]);
});

$app->get("/api/clients/new", function () use ($app) {
    $pdo = connectToDatabase();
    $newClients = $pdo
        ->query(
            "SELECT COUNT(*)
         FROM clients
         WHERE created_at BETWEEN NOW() - INTERVAL 30 DAY AND NOW()",
        )
        ->fetchColumn();

    return $app->json(["newClients" => (int) $newClients]);
});

$app->get("/api/traffic/conversion", function () use ($app) {
    $pdo = connectToDatabase();
    $conversionRate = $pdo
        ->query(
            "SELECT ROUND(
            100.0 * COUNT(CASE WHEN EXISTS (
                SELECT 1
                FROM orders AS o
                WHERE o.visit_id = v.id
                  AND o.status = 'paid'
                  AND o.paid_at <= NOW()
            ) THEN 1 END)
            / NULLIF(COUNT(*), 0),
            2
         )
         FROM visits AS v
         WHERE v.started_at BETWEEN NOW() - INTERVAL 30 DAY AND NOW()",
        )
        ->fetchColumn();

    return $app->json([
        "conversionRate" =>
            $conversionRate === null ? null : (float) $conversionRate,
    ]);
});

$app->get("/api/sales/total", function () use ($app) {
    $pdo = connectToDatabase();
    $totalSales = $pdo
        ->query(
            "SELECT COALESCE(SUM(oi.quantity * oi.unit_price), 0)
         FROM orders AS o
         JOIN order_items AS oi ON oi.order_id = o.id
         WHERE o.status = 'paid'
           AND o.paid_at BETWEEN CAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') AS DATE)
                             AND NOW()",
        )
        ->fetchColumn();

    return $app->json(["totalSales" => (float) $totalSales]);
});

$app->get("/api/expenses/total", function () use ($app) {
    $pdo = connectToDatabase();
    $totalCost = $pdo
        ->query(
            "SELECT COALESCE(SUM(amount), 0)
         FROM expenses
         WHERE spent_at BETWEEN CAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') AS DATE)
                            AND NOW()",
        )
        ->fetchColumn();

    return $app->json(["totalCost" => (float) $totalCost]);
});

$app->run();
