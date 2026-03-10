<?php
/**
 * Database Setup & Seed Script
 * KomikStation
 * 
 * Run once: http://localhost/komikstation/setup.php
 */

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'komikstation';

try {
    // Connect without database first
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");

    echo "<h2>KomikStation — Database Setup</h2>";
    echo "<pre>";

    // ======== CREATE TABLES ========

    $pdo->exec("DROP TABLE IF EXISTS bookmarks, comments, ratings, pages, chapters, comic_genre, genres, comics, users");

    // Users
    $pdo->exec("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(100) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        avatar VARCHAR(255) DEFAULT NULL,
        role ENUM('user','admin') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    echo "✓ Table 'users' created\n";

    // Comics
    $pdo->exec("CREATE TABLE comics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        slug VARCHAR(255) NOT NULL UNIQUE,
        description TEXT,
        cover_image VARCHAR(255),
        author VARCHAR(100),
        artist VARCHAR(100),
        status ENUM('ongoing','completed','hiatus') DEFAULT 'ongoing',
        origin ENUM('manga','manhwa','manhua') DEFAULT 'manga',
        published_year INT,
        view_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_status (status),
        INDEX idx_origin (origin),
        INDEX idx_view_count (view_count),
        INDEX idx_created_at (created_at),
        FULLTEXT idx_search (title, description)
    ) ENGINE=InnoDB");
    echo "✓ Table 'comics' created\n";

    // Genres
    $pdo->exec("CREATE TABLE genres (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL UNIQUE,
        slug VARCHAR(50) NOT NULL UNIQUE
    ) ENGINE=InnoDB");
    echo "✓ Table 'genres' created\n";

    // Comic-Genre pivot
    $pdo->exec("CREATE TABLE comic_genre (
        comic_id INT NOT NULL,
        genre_id INT NOT NULL,
        PRIMARY KEY (comic_id, genre_id),
        FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE,
        FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    echo "✓ Table 'comic_genre' created\n";

    // Chapters
    $pdo->exec("CREATE TABLE chapters (
        id INT AUTO_INCREMENT PRIMARY KEY,
        comic_id INT NOT NULL,
        chapter_number DECIMAL(6,1) NOT NULL,
        title VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE,
        INDEX idx_comic_chapter (comic_id, chapter_number)
    ) ENGINE=InnoDB");
    echo "✓ Table 'chapters' created\n";

    // Pages
    $pdo->exec("CREATE TABLE pages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        chapter_id INT NOT NULL,
        page_number INT NOT NULL,
        image_url VARCHAR(500) NOT NULL,
        FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE CASCADE,
        INDEX idx_chapter_page (chapter_id, page_number)
    ) ENGINE=InnoDB");
    echo "✓ Table 'pages' created\n";

    // Ratings
    $pdo->exec("CREATE TABLE ratings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        comic_id INT NOT NULL,
        score TINYINT NOT NULL CHECK (score BETWEEN 1 AND 5),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_rating (user_id, comic_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    echo "✓ Table 'ratings' created\n";

    // Comments
    $pdo->exec("CREATE TABLE comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        comic_id INT NOT NULL,
        chapter_id INT DEFAULT NULL,
        body TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE,
        FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE SET NULL,
        INDEX idx_comic_comments (comic_id, created_at)
    ) ENGINE=InnoDB");
    echo "✓ Table 'comments' created\n";

    // Bookmarks
    $pdo->exec("CREATE TABLE bookmarks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        comic_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_bookmark (user_id, comic_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    echo "✓ Table 'bookmarks' created\n";

    // ======== SEED DATA ========
    echo "\n--- Seeding Data ---\n";

    // Admin user (password: admin)
    $adminHash = password_hash('admin', PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (username, email, password_hash, role) VALUES 
        ('admin', 'admin@gmail.com', '$adminHash', 'admin')");
    
    // Regular user (password: user)
    $userHash = password_hash('user', PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (username, email, password_hash, role) VALUES 
        ('user', 'user@gmail.com', '$userHash', 'user')");
    echo "✓ Users seeded (admin/admin, user/user)\n";

    // Genres
    $genres = [
        ['Action', 'action'], ['Adventure', 'adventure'], ['Comedy', 'comedy'],
        ['Drama', 'drama'], ['Fantasy', 'fantasy'], ['Horror', 'horror'],
        ['Mystery', 'mystery'], ['Romance', 'romance'], ['Sci-Fi', 'sci-fi'],
        ['Slice of Life', 'slice-of-life'], ['Sports', 'sports'], ['Thriller', 'thriller'],
        ['Supernatural', 'supernatural'], ['Martial Arts', 'martial-arts'],
        ['Isekai', 'isekai'], ['Shounen', 'shounen'], ['Seinen', 'seinen'],
        ['School', 'school'], ['Psychological', 'psychological'], ['Mecha', 'mecha']
    ];
    $genreStmt = $pdo->prepare("INSERT INTO genres (name, slug) VALUES (?, ?)");
    foreach ($genres as $g) {
        $genreStmt->execute($g);
    }
    echo "✓ " . count($genres) . " genres seeded\n";

    // Comics
    // Cover image URLs
    $coverImages = [
        'Solo Leveling'                => 'https://upload.wikimedia.org/wikipedia/en/9/94/Solo_Leveling_Webtoon.png',
        'One Piece'                    => 'https://upload.wikimedia.org/wikipedia/en/9/90/One_Piece%2C_Volume_61_Cover_%28Japanese%29.jpg',
        'Tower of God'                 => 'https://upload.wikimedia.org/wikipedia/en/3/37/Tower_of_God_main_image.png',
        'Naruto'                       => 'https://upload.wikimedia.org/wikipedia/en/9/94/NasutoShworudo.jpg',
        'The Beginning After The End'  => 'https://upload.wikimedia.org/wikipedia/en/d/db/The_Beginning_After_the_End.png',
        'Attack on Titan'              => 'https://upload.wikimedia.org/wikipedia/en/d/d6/Shingeki_no_Kyojin_manga_volume_1.jpg',
        'Martial Peak'                 => 'https://upload.wikimedia.org/wikipedia/en/a/a7/Martial_Peak_manhua.jpg',
        'Demon Slayer'                 => 'https://upload.wikimedia.org/wikipedia/en/0/09/Demon_Slayer_-_Kimetsu_no_Yaiba%2C_volume_1.jpg',
        'Omniscient Reader'            => 'https://upload.wikimedia.org/wikipedia/en/0/09/Omniscient_Reader%27s_Viewpoint.jpg',
        'Battle Through The Heavens'   => 'https://i.imgur.com/3b2fxQ1.jpg',
        'Jujutsu Kaisen'               => 'https://upload.wikimedia.org/wikipedia/en/4/46/Jujutsu_Kaisen_Volume_1.jpg',
        'Nano Machine'                 => 'https://upload.wikimedia.org/wikipedia/en/f/f9/Nano_Machine_manhwa.jpg',
    ];

    $comics = [
        ['Solo Leveling', 'solo-leveling', 'Sung Jinwoo, seorang hunter terlemah rank-E, menemukan dungeon ganda misterius. Setelah hampir mati, dia mendapatkan kekuatan System yang memungkinkannya naik level tanpa batas. Perjalanan epiknya dari yang terlemah menjadi yang terkuat dimulai.', 'Chugong', 'DUBU (Jang Sung-rak)', 'completed', 'manhwa', 2018, 125000],
        ['One Piece', 'one-piece', 'Monkey D. Luffy bertekad menjadi Raja Bajak Laut dengan menemukan harta karun legendaris One Piece. Bersama kru Topi Jerami, ia menjelajahi Grand Line menghadapi musuh kuat dan mengungkap misteri dunia.', 'Eiichiro Oda', 'Eiichiro Oda', 'ongoing', 'manga', 1999, 250000],
        ['Tower of God', 'tower-of-god', 'Bam memasuki menara misterius untuk mengejar Rachel, satu-satunya temannya. Di dalam menara, ia harus menghadapi ujian mematikan, politik antar faksi, dan mengungkap rahasia identitasnya sendiri.', 'SIU', 'SIU', 'ongoing', 'manhwa', 2010, 98000],
        ['Naruto', 'naruto', 'Uzumaki Naruto, ninja muda yang memiliki rubah ekor sembilan tersegel dalam tubuhnya, berjuang untuk mendapatkan pengakuan dan bermimpi menjadi Hokage, pemimpin desanya.', 'Masashi Kishimoto', 'Masashi Kishimoto', 'completed', 'manga', 1999, 200000],
        ['The Beginning After The End', 'the-beginning-after-the-end', 'King Grey memiliki kekuatan, kekayaan, dan prestise yang tak tertandingi. Namun kesendirian melingkupinya. Di bawah penampilan gagahnya, ia hanyalah cangkang manusia. Terlahir kembali ke dunia baru yang penuh sihir.', 'TurtleMe', 'Fuyuki23', 'ongoing', 'manhwa', 2018, 87000],
        ['Attack on Titan', 'attack-on-titan', 'Manusia hidup di balik tembok raksasa untuk melindungi diri dari Titan, makhluk humanoid pemakan manusia. Eren Yeager bertekad memusnahkan semua Titan setelah menyaksikan ibunya dimakan.', 'Hajime Isayama', 'Hajime Isayama', 'completed', 'manga', 2009, 180000],
        ['Martial Peak', 'martial-peak', 'Yang Kai, murid paling rendah di High Heaven Pavilion, menemukan Black Book misterius. Buku ini membuatnya memulai perjalanan menjadi praktisi bela diri terkuat di seluruh alam semesta.', 'Momo', 'Pikapi', 'ongoing', 'manhua', 2017, 76000],
        ['Demon Slayer', 'demon-slayer', 'Tanjiro Kamado harus menjadi pemburu iblis setelah keluarganya dibantai dan adiknya berubah menjadi iblis. Dengan tekad kuat, ia mencari cara untuk mengembalikan Nezuko menjadi manusia.', 'Koyoharu Gotouge', 'Koyoharu Gotouge', 'completed', 'manga', 2016, 155000],
        ['Omniscient Reader', 'omniscient-reader', 'Kim Dokja adalah satu-satunya pembaca novel web Three Ways to Survive the Apocalypse. Ketika novel itu menjadi kenyataan, hanya dia yang tahu bagaimana dunia akan berakhir — dan bagaimana cara bertahan.', 'sing N song', 'UMI', 'ongoing', 'manhwa', 2020, 92000],
        ['Battle Through The Heavens', 'battle-through-the-heavens', 'Xiao Yan pernah menjadi jenius, tapi kehilangan semua kekuatannya pada usia 12 tahun. Dengan cincin warisan misterius, ia memulai perjalanan untuk mendapatkan kembali kekuatannya dan mengungkap konspirasi besar.', 'Tian Can Tu Dou', 'Tian Can Tu Dou', 'ongoing', 'manhua', 2012, 68000],
        ['Jujutsu Kaisen', 'jujutsu-kaisen', 'Yuji Itadori, siswa SMA kuat secara fisik, terseret ke dunia jujutsu setelah menelan jari terkutuk Ryomen Sukuna. Ia bergabung dengan sekolah jujutsu untuk melawan kutukan.', 'Gege Akutami', 'Gege Akutami', 'completed', 'manga', 2018, 140000],
        ['Nano Machine', 'nano-machine', 'Yeo-un, pangeran buangan dari Demonic Cult, menerima injeksi nano machine dari keturunannya di masa depan. Dengan teknologi ini, ia harus bertahan hidup dan merebut posisi Cult Leader.', 'Han-Joong-Wol-Ya', 'Geum-Gang-Bul-Gae', 'ongoing', 'manhwa', 2020, 71000],
    ];

    $comicStmt = $pdo->prepare("INSERT INTO comics (title, slug, description, cover_image, author, artist, status, origin, published_year, view_count) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($comics as $c) {
        $cover = $coverImages[$c[0]] ?? null;
        array_splice($c, 3, 0, [$cover]);
        $comicStmt->execute($c);
    }
    echo "✓ " . count($comics) . " comics seeded\n";

    // Comic-Genre assignments
    $comicGenres = [
        1 => [1,2,5,13],        // Solo Leveling: Action, Adventure, Fantasy, Supernatural
        2 => [1,2,3,5,16],      // One Piece: Action, Adventure, Comedy, Fantasy, Shounen
        3 => [1,2,5,7],         // Tower of God: Action, Adventure, Fantasy, Mystery
        4 => [1,2,5,16],        // Naruto: Action, Adventure, Fantasy, Shounen
        5 => [1,2,5,15],        // TBATE: Action, Adventure, Fantasy, Isekai
        6 => [1,4,5,12,19],     // AoT: Action, Drama, Fantasy, Thriller, Psychological
        7 => [1,2,5,14],        // Martial Peak: Action, Adventure, Fantasy, Martial Arts
        8 => [1,2,13,16],       // Demon Slayer: Action, Adventure, Supernatural, Shounen
        9 => [1,2,5,9],         // Omniscient Reader: Action, Adventure, Fantasy, Sci-Fi
        10 => [1,2,5,14],       // BTTH: Action, Adventure, Fantasy, Martial Arts
        11 => [1,5,13,16],      // JJK: Action, Fantasy, Supernatural, Shounen
        12 => [1,2,5,9,14],     // Nano Machine: Action, Adventure, Fantasy, Sci-Fi, Martial Arts
    ];
    $cgStmt = $pdo->prepare("INSERT INTO comic_genre (comic_id, genre_id) VALUES (?, ?)");
    foreach ($comicGenres as $comicId => $genreIds) {
        foreach ($genreIds as $gid) {
            $cgStmt->execute([$comicId, $gid]);
        }
    }
    echo "✓ Comic-genre relationships seeded\n";

    // Chapters & Pages for each comic (3 chapters each, 5 pages each)
    $chapterStmt = $pdo->prepare("INSERT INTO chapters (comic_id, chapter_number, title, created_at) VALUES (?, ?, ?, ?)");
    $pageStmt = $pdo->prepare("INSERT INTO pages (chapter_id, page_number, image_url) VALUES (?, ?, ?)");

    $chapterId = 0;
    foreach ($comics as $idx => $comic) {
        $comicId = $idx + 1;
        for ($ch = 1; $ch <= 3; $ch++) {
            $daysAgo = (3 - $ch) * 7 + ($idx * 2);
            $date = date('Y-m-d H:i:s', strtotime("-{$daysAgo} days"));
            $chapterStmt->execute([$comicId, $ch, "Chapter $ch", $date]);
            $chapterId++;
            
            for ($pg = 1; $pg <= 5; $pg++) {
                // Use placeholder image URLs
                $imgUrl = "https://placehold.co/800x1200/1a1a2e/00f0ff?text=" . urlencode($comic[0]) . "+Ch{$ch}+P{$pg}";
                $pageStmt->execute([$chapterId, $pg, $imgUrl]);
            }
        }
    }
    echo "✓ 36 chapters with 180 pages seeded\n";

    // Sample ratings
    $ratingStmt = $pdo->prepare("INSERT INTO ratings (user_id, comic_id, score) VALUES (?, ?, ?)");
    $sampleRatings = [
        [1,1,5],[1,2,5],[1,3,4],[1,4,5],[1,6,5],[1,8,4],[1,11,5],
        [2,1,4],[2,2,5],[2,4,4],[2,5,5],[2,6,4],[2,8,5],[2,9,4],[2,11,4],[2,12,5]
    ];
    foreach ($sampleRatings as $r) {
        $ratingStmt->execute($r);
    }
    echo "✓ Sample ratings seeded\n";

    // Sample comments
    $commentStmt = $pdo->prepare("INSERT INTO comments (user_id, comic_id, body, created_at) VALUES (?, ?, ?, ?)");
    $sampleComments = [
        [2, 1, 'Solo Leveling emang the best! Artwork-nya gila banget 🔥', date('Y-m-d H:i:s', strtotime('-2 days'))],
        [1, 1, 'Sung Jinwoo character development-nya keren parah!', date('Y-m-d H:i:s', strtotime('-1 day'))],
        [2, 2, 'One Piece tidak pernah mengecewakan. Oda Sensei memang jenius!', date('Y-m-d H:i:s', strtotime('-3 days'))],
        [1, 2, 'Arc Wano salah satu arc terbaik 🏴‍☠️', date('Y-m-d H:i:s', strtotime('-1 day'))],
        [2, 6, 'Ending Attack on Titan bikin speechless...', date('Y-m-d H:i:s', strtotime('-5 days'))],
        [1, 8, 'Demon Slayer animasinya keren, tapi manga-nya juga mantap!', date('Y-m-d H:i:s', strtotime('-4 days'))],
    ];
    foreach ($sampleComments as $c) {
        $commentStmt->execute($c);
    }
    echo "✓ Sample comments seeded\n";

    echo "\n=============================\n";
    echo "✅ Setup selesai! Database '$dbname' siap digunakan.\n";
    echo "=============================\n";
    echo "\nAdmin login: admin / admin\n";
    echo "User login: user / user\n";
    echo "\n<a href='index.php'>→ Buka KomikStation</a>\n";
    echo "</pre>";

} catch (PDOException $e) {
    echo "<h3>Error:</h3><pre>" . $e->getMessage() . "</pre>";
}
