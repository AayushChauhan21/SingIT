<?php
include('demo.php');
include('hhh.php');
include('connection.php');
error_reporting(1);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$default_img_path = 'favicon_1.png';

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$baseApiUrl = $protocol . $host . "/SingIT/flutter_crud/";

// 1. Fetch Genre Options
$genreApiUrl = $baseApiUrl . "getGenres.php";
$genreOptions = [];
$response = @file_get_contents($genreApiUrl);
if ($response !== FALSE) {
    $genreOptions = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($genreOptions)) {
        $genreOptions = [];
    }
}

// 2. Fetch Artist Options
$artistApiUrl = $baseApiUrl . "getArtists.php";
$artistOptions = [];
$response = @file_get_contents($artistApiUrl);
if ($response !== FALSE) {
    $artistOptions = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($artistOptions)) {
        $artistOptions = [];
    }
}

// 3. Fetch Language Options
$languageApiUrl = $baseApiUrl . "getLanguage.php";
$languageOptions = [];
$response = @file_get_contents($languageApiUrl);
if ($response !== FALSE) {
    $languageOptions = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($languageOptions)) {
        $languageOptions = [];
    }
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

:root {
    --body-bg: #0b0f19;
    --form-surface: #131a26;
    --input-bg: #1c2536;
    --input-border: rgba(255, 255, 255, 0.05);
    --text-primary: #f8fafc;
    --text-secondary: #94a3b8;
    --accent-neon: #AA62C7;
    --accent-neon-glow: #6259ca;
    --danger-neon: #ef4444;
    --radius-music: 16px;
    --transition-music: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

@keyframes ottEntrance {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.music-form-panel {
    border: 1px solid rgba(255, 255, 255, 0.03);
    border-radius: var(--radius-music);
    padding: 2.5rem;
}

.music-heading {
    font-size: 1.75rem;
    font-weight: 700;
    color: var(--text-primary);
    letter-spacing: -0.5px;
}

.field-title {
    font-size: 0.85rem;
    font-weight: 500;
    color: var(--text-secondary);
    margin-bottom: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.music-input {
    border: 1px solid var(--input-border) !important;
    border-radius: 12px !important;
    color: var(--text-primary) !important;
    padding: 0.75rem 1rem !important;
    font-size: 0.95rem !important;
    transition: var(--transition-music) !important;
    box-shadow: none !important;
    height: auto !important;
}

.music-input:focus {
    border-color: var(--accent-neon) !important;
}

.music-input::placeholder {
    color: rgba(255, 255, 255, 0.25) !important;
}

.music-media-uploader-frame {
    border: 2px dashed rgba(255, 255, 255, 0.08);
    border-radius: var(--radius-music);
    aspect-ratio: 1 / 1;
    width: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 1rem;
    position: relative;
    cursor: pointer;
    overflow: hidden;
    transition: var(--transition-music);
}

.music-media-uploader-frame:hover {
    border-color: var(--accent-neon);
    background-color: rgba(255, 255, 255, 0.01);
}

.uploader-placeholder-text {
    font-size: 0.85rem;
    color: var(--text-secondary);
    font-weight: 500;
    pointer-events: none;
    z-index: 1;
}

.uploader-absolute-preview-img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    z-index: 2;
}

/* --- MULTI-API THUMBNAIL PICKER --- */
.cover-candidates-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(74px, 1fr));
    gap: 0.6rem;
    margin-top: 0.5rem;
}

.cover-candidate-card {
    position: relative;
    border: 2px solid rgba(255, 255, 255, 0.08);
    border-radius: 10px;
    overflow: hidden;
    cursor: pointer;
    background: rgba(255, 255, 255, 0.02);
    padding: 0;
    transition: var(--transition-music);
    aspect-ratio: 1 / 1;
}

.cover-candidate-card:hover {
    border-color: rgba(170, 98, 199, 0.65);
    transform: translateY(-2px);
}

.cover-candidate-card.active {
    border-color: var(--accent-neon);
    box-shadow: 0 0 0 2px rgba(170, 98, 199, 0.35);
}

.cover-candidate-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.cover-candidate-badge {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(11, 15, 25, 0.82);
    color: #f8fafc;
    font-size: 0.65rem;
    font-weight: 600;
    padding: 2px 4px;
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.poster-candidates-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 0.65rem;
    margin-top: 0.5rem;
}

.poster-candidate-card {
    position: relative;
    overflow: hidden;
    padding: 0;
    aspect-ratio: 16 / 9;
    border: 2px solid rgba(255, 255, 255, 0.08);
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.02);
    cursor: pointer;
    transition: var(--transition-music);
}

.poster-candidate-card:hover {
    border-color: rgba(170, 98, 199, 0.65);
    transform: translateY(-2px);
}

.poster-candidate-card.active {
    border-color: var(--accent-neon);
    box-shadow: 0 0 0 2px rgba(170, 98, 199, 0.35);
}

.poster-candidate-card img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.poster-candidate-badge {
    position: absolute;
    right: 0;
    bottom: 0;
    left: 0;
    overflow: hidden;
    padding: 2px 5px;
    background: rgba(11, 15, 25, 0.82);
    color: #f8fafc;
    font-size: 0.65rem;
    text-align: center;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.canvas-preview-frame {
    position: relative;
    overflow: hidden;
    width: 100%;
    aspect-ratio: 16 / 9;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    background: rgba(0, 0, 0, 0.45);
}

.canvas-preview-frame video {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.missing-singers-panel {
    border: 1px solid rgba(170, 98, 199, 0.3);
    border-radius: 14px;
    background: rgba(19, 26, 38, 0.92);
    padding: 1rem;
}

.missing-singer-card {
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 12px;
    padding: 0.85rem;
    background: rgba(255, 255, 255, 0.025);
}

.missing-taxonomy-card {
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 12px;
    padding: 0.85rem;
    background: rgba(255, 255, 255, 0.025);
}

.missing-singer-photo-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.missing-singer-photo-option {
    position: relative;
    width: 76px;
    height: 76px;
    overflow: hidden;
    border: 2px solid transparent;
    border-radius: 9px;
    padding: 0;
    background: #101520;
}

.missing-singer-photo-option.active {
    border-color: var(--accent-neon);
}

.missing-singer-photo-option img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.missing-singer-photo-option span {
    position: absolute;
    right: 0;
    bottom: 0;
    left: 0;
    overflow: hidden;
    padding: 2px;
    background: rgba(11, 15, 25, 0.85);
    color: #fff;
    font-size: 0.55rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.missing-singer-success {
    color: #79e2a8;
    font-weight: 600;
}

.canvas-candidate-pill {
    margin: 0.25rem 0.25rem 0 0;
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.06);
    color: var(--text-primary);
    font-size: 0.72rem;
}

.canvas-candidate-pill.active {
    border-color: var(--accent-neon);
    background: rgba(170, 98, 199, 0.2);
}

/* --- LYRICS SYNC TOOLBAR & WORD-BY-WORD LIVE STAGE --- */
.lyrics-sync-toolbar {
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 12px;
    padding: 0.75rem 1rem;
    background: rgba(255, 255, 255, 0.02);
    margin-bottom: 0.65rem;
}

.btn-sync-shift {
    background-color: rgba(255, 255, 255, 0.05) !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    color: var(--text-primary) !important;
    font-size: 0.78rem !important;
    font-weight: 600 !important;
    padding: 0.3rem 0.6rem !important;
    border-radius: 6px !important;
    transition: var(--transition-music) !important;
}

.btn-sync-shift:hover {
    background-color: var(--accent-neon) !important;
    border-color: var(--accent-neon) !important;
}

.lyrics-mode-badge {
    font-size: 0.72rem;
    font-weight: 600;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    background: rgba(170, 98, 199, 0.18);
    color: #e9d5ff;
    border: 1px solid rgba(170, 98, 199, 0.4);
}

.live-lyric-bar {
    border-left: 3px solid var(--accent-neon);
    background: rgba(170, 98, 199, 0.08);
    border-radius: 0 10px 10px 0;
    padding: 0.75rem 1rem;
    font-size: 1.05rem;
    color: var(--text-primary);
    min-height: 3.4rem;
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}

.live-lyric-line {
    line-height: 1.7;
    font-weight: 500;
    word-wrap: break-word;
}

.live-lyric-next {
    font-size: 0.82rem;
    color: var(--text-secondary);
    opacity: 0.7;
    min-height: 1.2rem;
}

.lrc-word {
    display: inline-block;
    border-radius: 5px;
    padding: 0 2px;
    cursor: pointer;
    transition: color 0.08s ease, background-color 0.08s ease, transform 0.08s ease;
}

.lrc-word.upcoming {
    color: rgba(248, 250, 252, 0.42);
}

.lrc-word.past {
    color: #f8fafc;
}

.lrc-word.active {
    color: #ffffff;
    background-color: var(--accent-neon);
    box-shadow: 0 0 12px rgba(170, 98, 199, 0.65);
    font-weight: 700;
    padding: 0 5px;
    transform: scale(1.04);
}

.music-dropdown-trigger {
    border: 1px solid var(--input-border);
    padding: 0.85rem 1.25rem;
    border-radius: 12px;
    cursor: pointer;
    font-weight: 500;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: var(--text-primary);
    transition: var(--transition-music);
}

.music-dropdown-trigger:hover {
    border-color: rgba(255, 255, 255, 0.15);
}

.custom-dropdown-list-style {
    background-color: #0e0e23;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-top: none;
    max-height: 220px;
    overflow-y: auto;
    border-radius: 0 0 12px 12px;
    padding: 0.75rem;
    display: none;
    position: absolute;
    width: 88.5%;
    z-index: 10;
}

.checkbox-item {
    display: flex;
    align-items: center;
    padding: 0.5rem;
    border-radius: 8px;
    cursor: pointer;
    transition: var(--transition-music);
    color: var(--text-silver);
}

.checkbox-item:hover {
    background-color: rgba(255, 255, 255, 0.03);
    color: var(--text-white);
}

.checkbox-item input[type="checkbox"] {
    margin-right: 12px;
    width: 18px;
    height: 18px;
    accent-color: var(--accent-neon);
    cursor: pointer;
}

.dropdown-img {
    margin-right: 12px;
    border-radius: 4px;
    object-fit: cover;
}

.artist-img {
    height: 36px;
    width: 28px;
}

.genre-lang-img {
    height: 28px;
    width: 36px;
}

.music-strip-bar-uploader {
    border: 1px solid var(--input-border);
    border-radius: 12px;
    padding: 0.75rem 1.25rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: var(--transition-music);
}

.music-strip-bar-uploader:hover {
    border-color: rgba(255, 255, 255, 0.12);
}

.btn-music-action-trigger {
    background-color: rgba(255, 255, 255, 0.04) !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    color: var(--text-primary) !important;
    padding: 0.5rem 1.25rem !important;
    font-size: 0.85rem !important;
    font-weight: 600 !important;
    border-radius: 8px !important;
    transition: var(--transition-music) !important;
}

.btn-music-action-trigger:hover {
    background-color: var(--accent-neon) !important;
    border-color: var(--accent-neon) !important;
}

.music-filename-status-string {
    font-size: 0.9rem;
    color: var(--text-secondary);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 70%;
}

.btn-music-master-deploy {
    background-color: var(--accent-neon) !important;
    color: var(--text-white) !important;
    font-weight: 700 !important;
    font-size: 0.95rem !important;
    padding: 0.85rem 3.5rem !important;
    border-radius: 10px !important;
    border: none !important;
    transition: var(--transition-music) !important;
}

.btn-music-master-deploy:hover {
    transform: translateY(-2px);
}

.error {
    color: var(--danger-neon);
    font-size: 0.8rem;
    margin-top: 0.35rem;
    display: none;
    font-weight: 500;
}

.breadcrumb-item a {
    color: var(--text-secondary) !important;
    text-decoration: none;
}

.breadcrumb-item.active {
    color: var(--accent-neon) !important;
}

sweet-alert p {
    color: #a8afc700;
}
</style>

<div class="page-header">
    <div>
        <h2 class="main-content-title tx-24 mg-b-5">Add Songs</h2>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="home.php">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Add Songs</li>
        </ol>
    </div>
</div>

<div class="music-container px-3">
    <form action="../flutter_crud/addSongs.php" method="post" enctype="multipart/form-data" id="form1"
        class="mb-4 font-weight-bold border bg-white p-5 shadow music-form-panel">

        <div
            class="d-flex align-items-center justify-content-between mb-4 pb-2 border-bottom border-white border-opacity-5">
            <h1 class="music-heading mb-0">Add new item</h1>
        </div>

        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) ?>">
        <input type="hidden" name="originalAudioUrl" id="originalAudioUrl">
        <input type="hidden" name="originalAudioLicenseJson" id="originalAudioLicenseJson">

        <div class="row g-4">

            <!-- LEFT WORKSPACE AREA: VISUAL ALBUM IMAGES -->
            <div class="col-xl-4 col-lg-5 col-md-12">
                <div class="d-flex flex-column gap-4">

                    <div>
                        <div class="field-title">Album Cover Matrix Preview</div>
                        <div class="music-media-uploader-frame" id="trigger_manualImage">
                            <img id="albumImagePreview" src="" class="uploader-absolute-preview-img"
                                style="display: none;" alt="Album Artwork Preview" crossorigin="anonymous">
                            <span class="uploader-placeholder-text" id="albumPlaceholderText">
                                <i class="uil uil-scenery d-block fs-2 mb-2"></i>
                                Upload cover art<br><small class="text-muted">(Auto-filled or Manual)</small>
                            </span>
                        </div>
                        <input type="hidden" name="albumImageUrl" id="albumImageUrl">
                        <input type="file" id="manualImage" name="manualImage" accept="image/*" class="d-none" />
                        <span class="error" id="imageError"></span>

                        <!-- MULTI-API THUMBNAIL SELECTOR -->
                        <div id="coverCandidatesWrapper" class="mt-3 d-none">
                            <div class="field-title mb-1">Choose Thumbnail from APIs</div>
                            <small class="text-muted d-block">Click any image to use it as the song cover.</small>
                            <div id="coverCandidatesGrid" class="cover-candidates-grid"></div>
                        </div>
                    </div>

                    <div>
                        <div class="field-title">Distribution Poster Layer</div>
                        <div class="music-media-uploader-frame" id="trigger_posterImage" style="aspect-ratio: 16 / 9;">
                            <img id="posterImagePreview" src="" class="uploader-absolute-preview-img"
                                style="display: none;" alt="Poster Graphic Preview" crossorigin="anonymous">
                            <span class="uploader-placeholder-text" id="posterPlaceholderText">
                                <i class="uil uil-image d-block fs-2 mb-2"></i>
                                Upload landscape poster
                            </span>
                        </div>
                        <input type="file" id="posterImage" name="posterImage" accept="image/*" class="d-none" />
                        <input type="hidden" name="posterImageUrl" id="posterImageUrl">
                        <span class="error" id="posterImageError"></span>
                        <div id="posterCandidatesWrapper" class="mt-3 d-none">
                            <div class="field-title mb-1">Choose a Landscape Poster</div>
                            <small class="text-muted d-block">Select a 16:9 image to use as the distribution poster.</small>
                            <div id="posterCandidatesGrid" class="poster-candidates-grid"></div>
                        </div>
                    </div>

                    <div class="music-card p-3">
                        <div class="field-title">Looping Canvas / Reel Video (Optional)</div>
                        <div class="canvas-preview-frame mb-2" id="canvasPreviewFrame">
                                <video id="canvasVideoPreview" autoplay muted loop playsinline hidden></video>
                                <span id="canvasVideoPlaceholder" class="uploader-placeholder-text position-absolute top-50 start-50 translate-middle text-center">
                                    Select a video or an available clip
                                </span>
                        </div>
                        <input type="hidden" name="canvasVideoUrl" id="canvasVideoUrl">
                        <input type="file" id="canvasVideoFile" name="canvasVideoFile"
                            accept="video/mp4,video/webm" class="d-none">
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-outline-light" id="chooseCanvasVideo">
                                Choose MP4 / WebM
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="clearCanvasVideo">
                                Clear Video
                            </button>
                        </div>
                        <div id="canvasCandidatesWrapper" class="mt-2 d-none">
                            <small class="text-muted d-block">Available short video clips:</small>
                            <div id="canvasCandidatesPills"></div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- RIGHT WORKSPACE AREA: INPUT FORM CONTROLS & AUDIO UPLOADERS -->
            <div class="col-xl-8 col-lg-7 col-md-12">
                <div class="row g-3">

                    <div class="col-12">
                        <label class="field-title" for="trackName">Song Title</label>
                        <div class="input-group">
                            <input type="text" name="trackName" id="trackName" placeholder="Enter a song title..."
                                class="form-control music-input" autocomplete="off">
                            <button type="button" id="catalogSearchButton" class="btn btn-primary">
                                Search Song
                            </button>
                        </div>
                        <span class="error" id="trackNameError"></span>
                        <div id="catalogStatus" role="status" aria-live="polite" class="text-muted small mt-2"></div>
                        <div id="catalogResults" class="list-group d-none mt-1"
                            style="max-height: 260px; overflow-y: auto;" role="listbox"></div>
                    </div>

                    <div class="col-md-8 col-sm-12">
                        <div class="field-title">Collection Album Name</div>
                        <input type="text" name="albumName" id="albumName" placeholder="Enter Collection Album Title..."
                            class="form-control music-input">
                        <span class="error" id="albumError"></span>
                    </div>

                    <div class="col-md-4 col-sm-12">
                        <div class="field-title">Duration (Seconds)</div>
                        <input type="text" name="duration" id="duration" placeholder="e.g. 240"
                            class="form-control music-input">
                        <span class="error" id="durationError"></span>
                    </div>

                    <div class="col-md-4 col-sm-12 position-relative">
                        <div class="field-title">Genres Category Matrix</div>
                        <input type="hidden" name="genreId[]" id="selected_genre_id_list">
                        <div class="music-dropdown-trigger" id="custom-dropdown-header-genre">
                            <span id="selectionSummaryGenre" class="text-truncate">0 Selected</span>
                            <i class="uil uil-angle-down"></i>
                        </div>
                        <div id="custom-dropdown-list-genre" class="custom-dropdown-list-style">
                            <?php foreach ($genreOptions as $genre):
                                $image_src = htmlspecialchars($genre['image'] ?? $default_img_path); ?>
                            <label class="checkbox-item">
                                <input type="checkbox" value="<?= $genre['gid'] ?>"
                                    data-name="<?= htmlspecialchars($genre['name']) ?>" class="genre-checkbox">
                                <img src="<?= $image_src ?>" class="dropdown-img genre-lang-img" alt="">
                                <span><?= htmlspecialchars($genre['name']) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <span class="error" id="genreError"></span>
                    </div>

                    <div class="col-md-4 col-sm-12 position-relative">
                        <div class="field-title">Artists Mapping Matrix</div>
                        <input type="hidden" name="artistId[]" id="selected_artist_id_list">
                        <div class="music-dropdown-trigger" id="custom-dropdown-header-artist">
                            <span id="selectionSummaryArtist" class="text-truncate">0 Selected</span>
                            <i class="uil uil-angle-down"></i>
                        </div>
                        <div id="custom-dropdown-list-artist" class="custom-dropdown-list-style">
                            <?php foreach ($artistOptions as $artist):
                                $image_src = htmlspecialchars($artist['photo'] ?? $default_img_path); ?>
                            <label class="checkbox-item">
                                <input type="checkbox" value="<?= $artist['arid'] ?>"
                                    data-name="<?= htmlspecialchars($artist['name']) ?>" class="artist-checkbox">
                                <img src="<?= $image_src ?>" class="dropdown-img artist-img" alt="">
                                <span><?= htmlspecialchars($artist['name']) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <span class="error" id="artistError"></span>
                    </div>

                    <div class="col-md-4 col-sm-12 position-relative">
                        <div class="field-title">Languages Matrix</div>
                        <input type="hidden" name="languageId[]" id="selected_language_id_list">
                        <div class="music-dropdown-trigger" id="custom-dropdown-header-language">
                            <span id="selectionSummaryLanguage" class="text-truncate">0 Selected</span>
                            <i class="uil uil-angle-down"></i>
                        </div>
                        <div id="custom-dropdown-list-language" class="custom-dropdown-list-style">
                            <?php foreach ($languageOptions as $language):
                                $image_src = htmlspecialchars($language['image'] ?? $default_img_path); ?>
                            <label class="checkbox-item">
                                <input type="checkbox" value="<?= $language['lid'] ?>"
                                    data-name="<?= htmlspecialchars($language['name']) ?>" class="language-checkbox">
                                <img src="<?= $image_src ?>" class="dropdown-img genre-lang-img" alt="">
                                <span><?= htmlspecialchars($language['name']) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <span class="error" id="languageError"></span>
                    </div>

                    <div class="col-12 d-none" id="missingSingersPanel" aria-live="polite">
                        <div class="missing-singers-panel">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div>
                                    <div class="field-title mb-1">Missing Singer(s) Detected</div>
                                    <small class="text-muted">Review a singer and add them to the artist list without leaving this form.</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="dismissMissingSingersPanel">
                                    Hide
                                </button>
                            </div>
                            <div id="missingSingersStatus" class="small text-muted mt-2"></div>
                            <div id="missingSingersList" class="d-grid gap-2 mt-2"></div>
                        </div>
                    </div>

                    <div class="col-12 d-none" id="missingGenresPanel" aria-live="polite">
                        <div class="missing-singers-panel">
                            <div class="field-title mb-1">Missing Genre(s) Detected</div>
                            <div id="missingGenresStatus" class="small text-muted"></div>
                            <div id="missingGenresList" class="d-grid gap-2 mt-2"></div>
                        </div>
                    </div>

                    <div class="col-12 d-none" id="missingLanguagesPanel" aria-live="polite">
                        <div class="missing-singers-panel">
                            <div class="field-title mb-1">Missing Language(s) Detected</div>
                            <div id="missingLanguagesStatus" class="small text-muted"></div>
                            <div id="missingLanguagesList" class="d-grid gap-2 mt-2"></div>
                        </div>
                    </div>

                    <div class="col-md-12 col-sm-12">
                        <div class="field-title">Selected Song Preview</div>
                        <audio id="catalogAudioPreview" controls preload="none" class="w-100"
                            aria-label="Preview selected song audio" hidden></audio>
                        <small id="audioPreviewStatus" class="text-muted">Select a search result or attach a local audio file to preview sync.</small>
                    </div>

                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <div class="field-title mb-0">Synced Lyrics Verbatim Transcripts</div>
                            <div class="d-flex align-items-center gap-2">
                                <span id="lyricsModeBadge" class="lyrics-mode-badge d-none">Line-by-Line</span>
                                <button type="button" class="btn btn-sync-shift" id="importLrcBtn">Load .LRC</button>
                                <input type="file" id="importLrcFile" accept=".lrc,.elrc,.txt" class="d-none">
                            </div>
                        </div>

                        <!-- LRCLIB VERSION PICKER + SYNC SHIFTER + LIVE WORD-BY-WORD STAGE -->
                        <div id="lyricsSyncToolbar" class="lyrics-sync-toolbar d-none">
                            <div id="lrclibVersionWrapper" class="mb-2 d-none">
                                <label for="lrclibVersionSelect" class="small text-muted d-block mb-1">
                                    LRCLIB Synced Versions (pick closest duration match):
                                </label>
                                <select id="lrclibVersionSelect" class="form-control form-select music-input py-1"></select>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    <span class="small text-muted me-1">Shift Timings:</span>
                                    <button type="button" class="btn btn-sync-shift" data-shift="-2">-2s</button>
                                    <button type="button" class="btn btn-sync-shift" data-shift="-1">-1s</button>
                                    <button type="button" class="btn btn-sync-shift" data-shift="-0.5">-0.5s</button>
                                    <button type="button" class="btn btn-sync-shift" data-shift="0.5">+0.5s</button>
                                    <button type="button" class="btn btn-sync-shift" data-shift="1">+1s</button>
                                    <button type="button" class="btn btn-sync-shift" data-shift="2">+2s</button>
                                    <button type="button" class="btn btn-sync-shift" id="resetLyricsSyncBtn">Reset</button>
                                </div>
                                <span id="syncOffsetBadge" class="small text-muted">Offset: 0.0s</span>
                            </div>

                            <div id="liveLyricPreview" class="live-lyric-bar mt-2 d-none">
                                <div id="liveLyricText" class="live-lyric-line">Play audio above to test lyric sync…</div>
                                <div id="liveLyricNext" class="live-lyric-next"></div>
                            </div>
                        </div>

                        <textarea name="syncedLyrics" id="syncedLyrics" rows="6"
                            placeholder="Supports line-by-line [00:12.30] and word-by-word [00:12.30] <00:12.30>Word <00:13.10>timing..."
                            class="form-control music-input" style="min-height: 140px; resize: vertical;"></textarea>
                        <span class="error" id="lyricsError"></span>
                    </div>

                    <div class="col-12">
                        <div class="field-title">Plain Lyrics (saved when synced lyrics are empty)</div>
                        <textarea name="plainLyrics" id="plainLyrics" rows="4"
                            placeholder="Plain lyrics from LRCLIB, or enter them manually"
                            class="form-control music-input" style="min-height: 100px; resize: vertical;"></textarea>
                    </div>

                    <div class="col-md-12 col-sm-12">
                        <div class="field-title">Original Song Audio (Any Format)</div>
                        <div class="music-strip-bar-uploader">
                            <span class="music-filename-status-string" id="custom-text_original">No original audio file attached.</span>
                            <button type="button" class="btn btn-music-action-trigger" id="custom-button_original">SELECT AUDIO</button>
                        </div>
                        <input type="file" id="audio_original" name="audio_original" accept="audio/*" class="d-none">
                    </div>

                    <div class="col-md-12 col-sm-12">
                        <div class="field-title">Acapella Vocal Waveform Stem</div>
                        <div class="music-strip-bar-uploader">
                            <span class="music-filename-status-string" id="custom-text_vocal">No vocal file attached yet.</span>
                            <button type="button" class="btn btn-music-action-trigger" id="custom-button_vocal">SELECT STEM</button>
                        </div>
                        <input type="file" id="audio_vocal" name="audio_vocal" accept="audio/*" class="d-none" />
                        <span class="error" id="audioVocalError"></span>
                    </div>

                    <div class="col-md-12 col-sm-12">
                        <div class="field-title">Instrumental Waveform Stem</div>
                        <div class="music-strip-bar-uploader">
                            <span class="music-filename-status-string" id="custom-text_i">No instrumental file attached yet.</span>
                            <button type="button" class="btn btn-music-action-trigger" id="custom-button_i">SELECT STEM</button>
                        </div>
                        <input type="file" id="audio_i" name="audio_i" accept="audio/*" class="d-none" />
                        <span class="error" id="audioIError"></span>
                    </div>

                </div>
            </div>

        </div>

        <div class="text-center mt-5 pt-2">
            <div id="pendingItemsNotice" class="alert alert-warning d-none" role="alert"></div>
            <input type="submit" value="Insert" name="insert" id="insert" class="btn btn-music-master-deploy shadow">
        </div>

    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
function restoreScroll() {
    if (document.body.classList.contains('swal-open')) {
        document.body.classList.remove('swal-open');
    }
    document.body.style.overflow = '';
    document.documentElement.style.overflowY = 'auto';
}

function showSuccessAlert(msg, callback = null) {
    swal({
        title: 'Well done!',
        text: msg,
        type: 'success',
        confirmButtonColor: '#2563eb',
        onClose: restoreScroll,
        allowOutsideClick: true,
        showConfirmButton: true
    }, callback);
}

function showErrorAlert(msg, callback = null) {
    swal({
        title: 'Oops!',
        text: msg,
        type: 'error',
        confirmButtonColor: '#ef4444',
        onClose: restoreScroll,
        allowOutsideClick: true,
        showConfirmButton: true
    }, callback);
}

function setupCustomDropdown(headerId, listId, checkboxClass, summaryId, hiddenInputId, errorId) {
    const dropdownHeader = document.getElementById(headerId);
    const dropdownList = document.getElementById(listId);
    const selectionSummary = document.getElementById(summaryId);
    const hiddenInput = document.getElementById(hiddenInputId);
    const selectionError = document.getElementById(errorId);

    dropdownHeader.addEventListener('click', (e) => {
        e.stopPropagation();
        $('.custom-dropdown-list-style').not($(dropdownList)).slideUp(150);
        $(dropdownList).slideToggle(200);
        selectionError.textContent = "";
        selectionError.style.display = 'none';
    });

    $(dropdownList).on('change', `.${checkboxClass}`, function() {
        const selectedIds = [];
        $(dropdownList).find(`.${checkboxClass}:checked`).each(function() {
            selectedIds.push(this.value);
        });

        hiddenInput.value = selectedIds.join(',');
        selectionSummary.textContent = selectedIds.length > 0 ? `${selectedIds.length} Selected` : "0 Selected";

        if (selectedIds.length > 0) {
            selectionError.textContent = "";
            selectionError.style.display = 'none';
        }
    });
}

setupCustomDropdown('custom-dropdown-header-genre', 'custom-dropdown-list-genre', 'genre-checkbox',
    'selectionSummaryGenre', 'selected_genre_id_list', 'genreError');
setupCustomDropdown('custom-dropdown-header-artist', 'custom-dropdown-list-artist', 'artist-checkbox',
    'selectionSummaryArtist', 'selected_artist_id_list', 'artistError');
setupCustomDropdown('custom-dropdown-header-language', 'custom-dropdown-list-language', 'language-checkbox',
    'selectionSummaryLanguage', 'selected_language_id_list', 'languageError');

window.addEventListener('click', () => {
    $('.custom-dropdown-list-style').slideUp(150);
});
$('.custom-dropdown-list-style').on('click', (e) => e.stopPropagation());

const linkContainerToInput = (frameId, inputId, previewImgId, placeholderId, onManualPick = null) => {
    const frame = document.getElementById(frameId);
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewImgId);
    const placeholder = document.getElementById(placeholderId);

    frame.addEventListener('click', () => input.click());
    input.addEventListener('change', () => {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = (e) => {
                preview.src = e.target.result;
                preview.style.display = 'block';
                placeholder.style.display = 'none';
                if (typeof onManualPick === 'function') {
                    onManualPick();
                }
            };
            reader.readAsDataURL(input.files[0]);
        }
    });
};

linkContainerToInput('trigger_manualImage', 'manualImage', 'albumImagePreview', 'albumPlaceholderText', () => {
    document.getElementById('albumImageUrl').value = '';
    document.querySelectorAll('.cover-candidate-card.active').forEach(card => card.classList.remove('active'));
});
linkContainerToInput('trigger_posterImage', 'posterImage', 'posterImagePreview', 'posterPlaceholderText', () => {
    document.getElementById('posterImageUrl').value = '';
    document.querySelectorAll('.poster-candidate-card.active').forEach(card => card.classList.remove('active'));
});
document.getElementById('posterImage').addEventListener('change', event => {
    if (event.currentTarget.files && event.currentTarget.files.length) {
        document.getElementById('posterImageUrl').value = '';
        document.querySelectorAll('.poster-candidate-card.active').forEach(card => card.classList.remove('active'));
    }
});

const pendingMissingItems = { singers: 0, genres: 0, languages: 0 };
window.singitPendingMissingItems = pendingMissingItems;
window.updateSingitPendingLock = function() {
    const insertButton = document.getElementById("insert");
    const notice = document.getElementById("pendingItemsNotice");
    const total = pendingMissingItems.singers + pendingMissingItems.genres + pendingMissingItems.languages;
    insertButton.disabled = total > 0;
    insertButton.classList.toggle("opacity-50", total > 0);
    insertButton.setAttribute("aria-disabled", total > 0 ? "true" : "false");
    notice.classList.toggle("d-none", total === 0);
    if (total === 0) {
        notice.textContent = "";
        return;
    }
    const descriptions = [
        ["singer", pendingMissingItems.singers],
        ["genre", pendingMissingItems.genres],
        ["language", pendingMissingItems.languages]
    ].filter(([, count]) => count > 0)
        .map(([label, count]) => `${count} ${label}${count === 1 ? "" : "s"}`);
    notice.textContent = `Resolve pending items before inserting song: ${descriptions.join(", ")} — click Insert on each item or Remove it from this song.`;
};
window.hasSingitPendingItems = () =>
    pendingMissingItems.singers + pendingMissingItems.genres + pendingMissingItems.languages > 0;
window.scrollToSingitPendingItems = function() {
    const panels = [
        ["missingSingersPanel", pendingMissingItems.singers],
        ["missingGenresPanel", pendingMissingItems.genres],
        ["missingLanguagesPanel", pendingMissingItems.languages]
    ];
    const firstPending = panels.find(([, count]) => count > 0);
    if (!firstPending) return;
    const panel = document.getElementById(firstPending[0]);
    panel.classList.remove("d-none");
    panel.scrollIntoView({ behavior: "smooth", block: "center" });
};

document.getElementById("form1").addEventListener("submit", function(e) {
    window.updateSingitPendingLock();
    if (window.hasSingitPendingItems()) {
        e.preventDefault();
        window.scrollToSingitPendingItems();
        return;
    }

    let valid = true;

    const trackName = document.getElementById("trackName");
    const duration = document.getElementById("duration");

    document.querySelectorAll(".error").forEach(el => {
        el.textContent = "";
        el.style.display = 'none';
    });

    if (trackName.value.trim() === "") {
        document.getElementById("trackNameError").textContent = "⚠️ Track name is required.";
        document.getElementById("trackNameError").style.display = "block";
        valid = false;
    }
    if (document.getElementById("selected_genre_id_list").value.trim() === "") {
        document.getElementById("genreError").textContent = "⚠️ Select at least one genre.";
        document.getElementById("genreError").style.display = "block";
        valid = false;
    }
    if (document.getElementById("selected_artist_id_list").value.trim() === "") {
        document.getElementById("artistError").textContent = "⚠️ Select at least one artist.";
        document.getElementById("artistError").style.display = "block";
        valid = false;
    }
    if (document.getElementById("selected_language_id_list").value.trim() === "") {
        document.getElementById("languageError").textContent = "⚠️ Select at least one language.";
        document.getElementById("languageError").style.display = "block";
        valid = false;
    }
    if (duration.value.trim() !== "" && (isNaN(duration.value) || parseInt(duration.value) < 0)) {
        document.getElementById("durationError").textContent = "⚠️ Enter valid duration (in seconds).";
        document.getElementById("durationError").style.display = "block";
        valid = false;
    }

    if (!valid) e.preventDefault();
});

[
    { input: "trackName", error: "trackNameError" },
    { input: "albumName", error: "albumError" },
    { input: "duration", error: "durationError" },
    { input: "syncedLyrics", error: "lyricsError" },
    { input: "audio_vocal", error: "audioVocalError" },
    { input: "audio_i", error: "audioIError" },
    { input: "posterImage", error: "posterImageError" },
    { input: "manualImage", error: "imageError" }
].forEach(({ input, error }) => {
    const el = document.getElementById(input);
    const err = document.getElementById(error);
    if (el) {
        if (el.type === 'text' || el.tagName === 'TEXTAREA') {
            el.addEventListener("input", () => {
                if (el.value.trim() !== "") err.style.display = "none";
            });
        } else if (el.type === 'file') {
            el.addEventListener("change", () => {
                if (el.files.length > 0) err.style.display = "none";
            });
        }
    }
});

const customFileSetup = (fileId, buttonId, textId) => {
    const realFileBtn = document.getElementById(fileId);
    const customBtn = document.getElementById(buttonId);
    const customTxt = document.getElementById(textId);

    customBtn.addEventListener("click", () => realFileBtn.click());
    realFileBtn.addEventListener("change", () => {
        customTxt.textContent = realFileBtn.files.length > 0
            ? realFileBtn.files[0].name
            : "No file chosen, yet.";
    });
};

customFileSetup("audio_vocal", "custom-button_vocal", "custom-text_vocal");
customFileSetup("audio_i", "custom-button_i", "custom-text_i");
customFileSetup("audio_original", "custom-button_original", "custom-text_original");
</script>

<script>
(() => {
    const titleInput = document.getElementById("trackName");
    const searchButton = document.getElementById("catalogSearchButton");
    const status = document.getElementById("catalogStatus");
    const results = document.getElementById("catalogResults");
    const audioPreview = document.getElementById("catalogAudioPreview");
    const audioPreviewStatus = document.getElementById("audioPreviewStatus");
    const audioUrlInput = document.getElementById("originalAudioUrl");
    const audioLicenseInput = document.getElementById("originalAudioLicenseJson");
    const originalAudioInput = document.getElementById("audio_original");
    const originalAudioLabel = document.getElementById("custom-text_original");
    const syncedLyricsInput = document.getElementById("syncedLyrics");
    const plainLyricsInput = document.getElementById("plainLyrics");
    const lyricsModeBadge = document.getElementById("lyricsModeBadge");
    const importLrcBtn = document.getElementById("importLrcBtn");
    const importLrcFile = document.getElementById("importLrcFile");
    const lyricsSyncToolbar = document.getElementById("lyricsSyncToolbar");
    const lrclibVersionWrapper = document.getElementById("lrclibVersionWrapper");
    const lrclibVersionSelect = document.getElementById("lrclibVersionSelect");
    const syncOffsetBadge = document.getElementById("syncOffsetBadge");
    const resetLyricsSyncBtn = document.getElementById("resetLyricsSyncBtn");
    const liveLyricPreview = document.getElementById("liveLyricPreview");
    const liveLyricText = document.getElementById("liveLyricText");
    const liveLyricNext = document.getElementById("liveLyricNext");
    const coverCandidatesWrapper = document.getElementById("coverCandidatesWrapper");
    const coverCandidatesGrid = document.getElementById("coverCandidatesGrid");
    const posterCandidatesWrapper = document.getElementById("posterCandidatesWrapper");
    const posterCandidatesGrid = document.getElementById("posterCandidatesGrid");
    const posterImageUrlInput = document.getElementById("posterImageUrl");
    const posterImagePreview = document.getElementById("posterImagePreview");
    const posterPlaceholderText = document.getElementById("posterPlaceholderText");
    const posterImageInput = document.getElementById("posterImage");
    const canvasVideoUrlInput = document.getElementById("canvasVideoUrl");
    const canvasVideoFileInput = document.getElementById("canvasVideoFile");
    const canvasVideoPreview = document.getElementById("canvasVideoPreview");
    const canvasVideoPlaceholder = document.getElementById("canvasVideoPlaceholder");
    const canvasCandidatesWrapper = document.getElementById("canvasCandidatesWrapper");
    const canvasCandidatesPills = document.getElementById("canvasCandidatesPills");
    const chooseCanvasVideoButton = document.getElementById("chooseCanvasVideo");
    const clearCanvasVideoButton = document.getElementById("clearCanvasVideo");
    const albumImageUrlInput = document.getElementById("albumImageUrl");
    const albumImagePreview = document.getElementById("albumImagePreview");
    const albumPlaceholderText = document.getElementById("albumPlaceholderText");
    const manualImageInput = document.getElementById("manualImage");
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    const missingSingersPanel = document.getElementById("missingSingersPanel");
    const missingSingersStatus = document.getElementById("missingSingersStatus");
    const missingSingersList = document.getElementById("missingSingersList");
    const dismissMissingSingersPanel = document.getElementById("dismissMissingSingersPanel");
    const missingGenresPanel = document.getElementById("missingGenresPanel");
    const missingGenresStatus = document.getElementById("missingGenresStatus");
    const missingGenresList = document.getElementById("missingGenresList");
    const missingLanguagesPanel = document.getElementById("missingLanguagesPanel");
    const missingLanguagesStatus = document.getElementById("missingLanguagesStatus");
    const missingLanguagesList = document.getElementById("missingLanguagesList");

    if (!titleInput || !searchButton || !status || !results || !audioPreview
        || !audioPreviewStatus || !audioUrlInput || !audioLicenseInput || !csrfInput) {
        console.error("Song search controls or CSRF token are missing.");
        return;
    }

    let searchTimer = null;
    let requestVersion = 0;
    let previewReadyMessage = "Preview audio is ready. Press play to listen.";
    let lrclibCandidates = [];
    let baseSyncedLyrics = "";
    let totalShiftSec = 0;
    let parsedLrcLines = [];
    let hasWordLevelTimings = false;
    let renderedLineIndex = -2;
    let activeWordSpans = [];
    let syncRafId = null;
    let localAudioBlobUrl = null;
    let localCanvasBlobUrl = null;
    let missingSingerRows = [];
    let missingGenreRows = [];
    let missingLanguageRows = [];
    let missingLookupVersion = 0;
    let missingItemsGeneration = 0;

    const sourceLabels = {
        jiosaavn: "JioSaavn",
        piped: "Piped",
        itunes: "iTunes",
        deezer: "Deezer",
        lrclib: "LRCLIB",
        verome: "Verome",
        musicbrainz: "MusicBrainz",
        lyrics_ovh: "Lyrics.ovh",
        theaudiodb: "TheAudioDB",
        genius: "Genius",
        discogs: "Discogs",
        audius: "Audius",
        jamendo: "Jamendo"
    };

    function formatDuration(sec) {
        if (sec === null || sec === undefined || isNaN(sec)) return "?:??";
        const total = Math.max(0, Math.round(Number(sec)));
        const mins = Math.floor(total / 60);
        const rem = total % 60;
        return `${mins}:${String(rem).padStart(2, "0")}`;
    }

    function parseTimestampToSec(m, s, frac) {
        const mins = parseInt(m, 10);
        const secs = parseInt(s, 10);
        const fracSec = frac ? parseFloat("0." + frac) : 0;
        return mins * 60 + secs + fracSec;
    }

    // Shifts BOTH [mm:ss.xx] line tags AND <mm:ss.xx> word tags
        // Shifts [mm:ss.xx], <mm:ss.xx>, and (mm:ss.xx) timestamps
    function shiftLrcTimestamps(lrcText, shiftSec) {
        if (!lrcText || !shiftSec) return lrcText;
        const pairs = { "[": "]", "<": ">", "(": ")" };
        return lrcText.replace(/([\[<(])(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?([\]>)])/g, (full, open, m, s, frac, close) => {
            if (pairs[open] !== close) {
                return full;
            }
            let total = parseTimestampToSec(m, s, frac) + shiftSec;
            if (total < 0) total = 0;
            const totalCentis = Math.round(total * 100);
            const outMins = Math.floor(totalCentis / 6000);
            const outSecs = Math.floor((totalCentis % 6000) / 100);
            const outCentis = totalCentis % 100;
            return `${open}${String(outMins).padStart(2, "0")}:${String(outSecs).padStart(2, "0")}.${String(outCentis).padStart(2, "0")}${close}`;
        });
    }


    function splitWordToken(rawChunk) {
        const leadingSpace = /^\s+/.test(rawChunk) ? " " : "";
        const trailingSpace = /\s+$/.test(rawChunk) ? " " : "";
        const core = rawChunk.trim();
        return { leadingSpace, core, trailingSpace };
    }

    function parseTimedWordSegments(content, defaultStartTime, tagRegex) {
        const matches = [...content.matchAll(tagRegex)];
        if (!matches.length) {
            return { words: [], explicitEndTime: null };
        }

        const words = [];
        let explicitEndTime = null;

        // Text appearing before the first inline word tag inherits the line's start time
        const firstIndex = matches[0].index;
        if (firstIndex > 0) {
            const prefixRaw = content.slice(0, firstIndex);
            const { core, trailingSpace } = splitWordToken(prefixRaw);
            if (core !== "") {
                words.push({
                    time: defaultStartTime,
                    endTime: null,
                    text: core,
                    trailingSpace
                });
            }
        }

        matches.forEach((match, i) => {
            const wordTime = parseTimestampToSec(match[1], match[2], match[3]);
            const segStart = match.index + match[0].length;
            const segEnd = i + 1 < matches.length ? matches[i + 1].index : content.length;
            const rawChunk = content.slice(segStart, segEnd);
            const { leadingSpace, core, trailingSpace } = splitWordToken(rawChunk);

            // Preserve space between previous token and this token if rawChunk had leading whitespace
            if (leadingSpace && words.length > 0 && !words[words.length - 1].trailingSpace) {
                words[words.length - 1].trailingSpace = " ";
            }

            if (core === "") {
                // Trailing end-timestamp marker like <00:15.40> at end of line
                if (words.length > 0 && words[words.length - 1].endTime === null) {
                    words[words.length - 1].endTime = wordTime;
                }
                if (i === matches.length - 1) {
                    explicitEndTime = wordTime;
                }
                return;
            }

            words.push({
                time: wordTime,
                endTime: null,
                text: core,
                trailingSpace
            });
        });

        for (let i = 0; i < words.length; i++) {
            if (words[i].endTime === null && i + 1 < words.length) {
                words[i].endTime = words[i + 1].time;
            }
        }

        return { words, explicitEndTime };
    }

        function parseLrcLines(lrcText) {
        const lines = [];
        let foundWords = false;
        if (!lrcText) {
            hasWordLevelTimings = false;
            return lines;
        }

        const leadingBracketRegex = /^(?:\s*\[(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?\])+/;
        const singleBracketRegex = /\[(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?\]/g;
        const angleTagRegex = /<(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?>/g;
        const parenTagRegex = /\((\d{1,2}):(\d{2})(?:\.(\d{1,3}))?\)/g;

        lrcText.split(/\r?\n/).forEach(rawLine => {
            const trimmedLine = rawLine.trim();
            if (!trimmedLine) return;

            const leadingMatch = trimmedLine.match(leadingBracketRegex);
            let lineStartTimes = [];
            let remainder = trimmedLine;

            if (leadingMatch) {
                const prefixTags = [...leadingMatch[0].matchAll(singleBracketRegex)];
                lineStartTimes = prefixTags.map(m => parseTimestampToSec(m[1], m[2], m[3]));
                remainder = trimmedLine.slice(leadingMatch[0].length);
            }

            // Case 1: Enhanced LRC using <mm:ss.xx> word timestamps
            if (/<(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?>/.test(remainder)) {
                const startTimes = lineStartTimes.length ? lineStartTimes : [null];
                startTimes.forEach(startTime => {
                    const firstAngle = remainder.match(/<(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?>/);
                    const baseTime = startTime !== null
                        ? startTime
                        : parseTimestampToSec(firstAngle[1], firstAngle[2], firstAngle[3]);
                    const { words, explicitEndTime } = parseTimedWordSegments(remainder, baseTime, angleTagRegex);
                    const plainText = words.map(w => w.text + w.trailingSpace).join("").trim();
                    if (words.length) {
                        foundWords = true;
                        lines.push({
                            time: Math.min(baseTime, words[0].time),
                            endTime: explicitEndTime,
                            text: plainText,
                            words
                        });
                    }
                });
                return;
            }

            // Case 2: Parenthesis word-by-word LRC like (00:20.20) Khairiyat (00:21.59) puchho
            if (/\((\d{1,2}):(\d{2})(?:\.(\d{1,3}))?\)/.test(remainder)) {
                const startTimes = lineStartTimes.length ? lineStartTimes : [null];
                startTimes.forEach(startTime => {
                    const firstParen = remainder.match(/\((\d{1,2}):(\d{2})(?:\.(\d{1,3}))?\)/);
                    const baseTime = startTime !== null
                        ? startTime
                        : parseTimestampToSec(firstParen[1], firstParen[2], firstParen[3]);
                    const { words, explicitEndTime } = parseTimedWordSegments(remainder, baseTime, parenTagRegex);
                    const plainText = words.map(w => w.text + w.trailingSpace).join("").trim();
                    if (words.length) {
                        if (words.length > 1) {
                            foundWords = true;
                        }
                        lines.push({
                            time: Math.min(baseTime, words[0].time),
                            endTime: explicitEndTime,
                            text: plainText,
                            words
                        });
                    }
                });
                return;
            }

            // Case 3: Inline square-bracket word-by-word LRC like [00:12.30]Word [00:13.10]Next
            if (lineStartTimes.length && /\[(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?\]/.test(remainder)) {
                const baseTime = lineStartTimes[0];
                const { words, explicitEndTime } = parseTimedWordSegments(remainder, baseTime, singleBracketRegex);
                const plainText = words.map(w => w.text + w.trailingSpace).join("").trim();
                if (words.length) {
                    foundWords = true;
                    lines.push({
                        time: Math.min(baseTime, words[0].time),
                        endTime: explicitEndTime,
                        text: plainText,
                        words
                    });
                }
                return;
            }

            // Case 4: Standard line-by-line LRC
            if (lineStartTimes.length) {
                const cleanText = remainder.trim();
                lineStartTimes.forEach(startTime => {
                    lines.push({
                        time: startTime,
                        endTime: null,
                        text: cleanText,
                        words: []
                    });
                });
            }
        });

        lines.sort((a, b) => a.time - b.time);

        for (let i = 0; i < lines.length; i++) {
            const nextLineTime = i + 1 < lines.length ? lines[i + 1].time : lines[i].time + 5;
            if (lines[i].endTime === null) {
                lines[i].endTime = nextLineTime;
            }
            if (lines[i].words.length) {
                const lastWord = lines[i].words[lines[i].words.length - 1];
                if (lastWord.endTime === null) {
                    lastWord.endTime = Math.max(lines[i].endTime, lastWord.time + 0.5);
                }
            }
        }

        hasWordLevelTimings = foundWords;
        return lines;
    }


    function updateLyricsModeBadge() {
        if (!parsedLrcLines.length) {
            lyricsModeBadge.classList.add("d-none");
            return;
        }
        lyricsModeBadge.textContent = hasWordLevelTimings
            ? "Word-by-Word Karaoke"
            : "Line-by-Line Synced";
        lyricsModeBadge.classList.remove("d-none");
    }

    function renderActiveLineDom(lineIndex) {
        renderedLineIndex = lineIndex;
        activeWordSpans = [];
        liveLyricText.replaceChildren();

        if (lineIndex < 0 || !parsedLrcLines[lineIndex]) {
            liveLyricText.textContent = "♪ …";
            liveLyricNext.textContent = parsedLrcLines[0]?.text ? `Next: ${parsedLrcLines[0].text}` : "";
            return;
        }

        const line = parsedLrcLines[lineIndex];
        const nextLine = parsedLrcLines[lineIndex + 1];
        liveLyricNext.textContent = nextLine && nextLine.text ? `Next: ${nextLine.text}` : "";

        if (line.words && line.words.length) {
            line.words.forEach(word => {
                const span = document.createElement("span");
                span.className = "lrc-word upcoming";
                span.textContent = word.text;
                span.title = `Jump to ${formatDuration(word.time)}`;
                span.addEventListener("click", () => {
                    if (!audioPreview.hidden) {
                        audioPreview.currentTime = word.time;
                        if (audioPreview.paused) {
                            audioPreview.play().catch(() => {});
                        }
                    }
                });
                liveLyricText.appendChild(span);
                if (word.trailingSpace) {
                    liveLyricText.appendChild(document.createTextNode(word.trailingSpace));
                }
                activeWordSpans.push({ el: span, word });
            });
        } else {
            liveLyricText.textContent = line.text || "♪ …";
        }
    }

    function updateLiveLyricDisplay() {
        if (!parsedLrcLines.length) {
            liveLyricPreview.classList.add("d-none");
            return;
        }
        liveLyricPreview.classList.remove("d-none");
        if (audioPreview.hidden || (!audioPreview.currentTime && audioPreview.paused)) {
            if (renderedLineIndex !== -3) {
                renderedLineIndex = -3;
                activeWordSpans = [];
                liveLyricText.textContent = hasWordLevelTimings
                    ? "Play audio above to see word-by-word highlight…"
                    : "Play audio above to test lyric sync…";
                liveLyricNext.textContent = parsedLrcLines[0]?.text ? `First line: ${parsedLrcLines[0].text}` : "";
            }
            return;
        }

        const now = audioPreview.currentTime;
        let activeIndex = -1;
        for (let i = 0; i < parsedLrcLines.length; i++) {
            if (parsedLrcLines[i].time <= now) {
                activeIndex = i;
            } else {
                break;
            }
        }

        if (activeIndex !== renderedLineIndex) {
            renderActiveLineDom(activeIndex);
        }

        // Highlight exact active word when word-by-word timestamps exist
        if (activeWordSpans.length) {
            let activeWordIdx = -1;
            for (let i = 0; i < activeWordSpans.length; i++) {
                const w = activeWordSpans[i].word;
                if (now >= w.time && now < w.endTime) {
                    activeWordIdx = i;
                    break;
                }
            }

            for (let i = 0; i < activeWordSpans.length; i++) {
                const { el, word } = activeWordSpans[i];
                let stateClass = "upcoming";
                if (i === activeWordIdx) {
                    stateClass = "active";
                } else if (now >= word.endTime || (activeWordIdx !== -1 && i < activeWordIdx)) {
                    stateClass = "past";
                }
                const targetClass = `lrc-word ${stateClass}`;
                if (el.className !== targetClass) {
                    el.className = targetClass;
                }
            }
        }
    }

    function stopSyncLoop() {
        if (syncRafId !== null) {
            window.cancelAnimationFrame(syncRafId);
            syncRafId = null;
        }
    }

    function startSyncLoop() {
        stopSyncLoop();
        const tick = () => {
            updateLiveLyricDisplay();
            if (!audioPreview.paused && !audioPreview.ended) {
                syncRafId = window.requestAnimationFrame(tick);
            } else {
                syncRafId = null;
            }
        };
        syncRafId = window.requestAnimationFrame(tick);
    }

    function updateOffsetBadge() {
        const sign = totalShiftSec > 0 ? "+" : "";
        syncOffsetBadge.textContent = `Offset: ${sign}${totalShiftSec.toFixed(1)}s`;
    }

    function refreshParsedLyrics(lrcText) {
        parsedLrcLines = parseLrcLines(lrcText);
        renderedLineIndex = -2;
        updateLyricsModeBadge();
        updateLiveLyricDisplay();
    }

    function setSyncedLyricsBase(lrcText) {
        baseSyncedLyrics = lrcText || "";
        totalShiftSec = 0;
        syncedLyricsInput.value = baseSyncedLyrics;
        updateOffsetBadge();
        refreshParsedLyrics(baseSyncedLyrics);
        if (baseSyncedLyrics.trim() !== "") {
            lyricsSyncToolbar.classList.remove("d-none");
        } else if (!lrclibCandidates.length) {
            lyricsSyncToolbar.classList.add("d-none");
        }
    }

    function applyLyricsShift(deltaSec) {
        if (!baseSyncedLyrics.trim()) return;
        totalShiftSec = Math.round((totalShiftSec + deltaSec) * 100) / 100;
        const shifted = shiftLrcTimestamps(baseSyncedLyrics, totalShiftSec);
        syncedLyricsInput.value = shifted;
        updateOffsetBadge();
        refreshParsedLyrics(shifted);
    }

    document.querySelectorAll(".btn-sync-shift[data-shift]").forEach(btn => {
        btn.addEventListener("click", () => {
            const delta = parseFloat(btn.dataset.shift || "0");
            if (!isNaN(delta) && delta !== 0) {
                applyLyricsShift(delta);
            }
        });
    });

    resetLyricsSyncBtn.addEventListener("click", () => {
        if (!baseSyncedLyrics.trim()) return;
        totalShiftSec = 0;
        syncedLyricsInput.value = baseSyncedLyrics;
        updateOffsetBadge();
        refreshParsedLyrics(baseSyncedLyrics);
    });

    syncedLyricsInput.addEventListener("input", () => {
        baseSyncedLyrics = syncedLyricsInput.value;
        totalShiftSec = 0;
        updateOffsetBadge();
        refreshParsedLyrics(baseSyncedLyrics);
        if (parsedLrcLines.length) {
            lyricsSyncToolbar.classList.remove("d-none");
        }
    });

    // Import local .lrc / .elrc word-by-word or line-by-line file
    importLrcBtn.addEventListener("click", () => importLrcFile.click());
    importLrcFile.addEventListener("change", () => {
        const file = importLrcFile.files && importLrcFile.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = e => {
            setSyncedLyricsBase(String(e.target.result || ""));
            importLrcFile.value = "";
        };
        reader.readAsText(file, "UTF-8");
    });

    // Load manually selected Original Song Audio into the preview player for offline sync testing
    if (originalAudioInput) {
        originalAudioInput.addEventListener("change", () => {
            const file = originalAudioInput.files && originalAudioInput.files[0];
            if (!file) return;
            if (localAudioBlobUrl) {
                URL.revokeObjectURL(localAudioBlobUrl);
            }
            localAudioBlobUrl = URL.createObjectURL(file);
            audioUrlInput.value = "";
            audioLicenseInput.value = "";
            setAudioPreview(
                localAudioBlobUrl,
                "Select an audio file to preview.",
                `Local audio "${file.name}" ready. Press play to verify lyric sync.`
            );
        });
    }

    lrclibVersionSelect.addEventListener("change", () => {
        const idx = parseInt(lrclibVersionSelect.value, 10);
        const picked = lrclibCandidates[idx];
        if (!picked) return;
        setSyncedLyricsBase(picked.synced_lyrics || "");
        if (picked.plain_lyrics && !plainLyricsInput.value.trim()) {
            plainLyricsInput.value = picked.plain_lyrics;
        }
    });

    function populateLrclibVersions(candidates) {
        lrclibCandidates = Array.isArray(candidates) ? candidates : [];
        lrclibVersionSelect.replaceChildren();
        if (!lrclibCandidates.length) {
            lrclibVersionWrapper.classList.add("d-none");
            return;
        }
        lrclibCandidates.forEach((cand, idx) => {
            const opt = document.createElement("option");
            opt.value = String(idx);
            let diffLabel = "";
            if (cand.diff !== null && cand.diff !== undefined) {
                diffLabel = cand.diff === 0
                    ? " · exact length"
                    : ` · ${cand.diff > 0 ? "+" : ""}${cand.diff}s diff`;
            }
            const labelParts = [
                `#${idx + 1}`,
                cand.track_name || "Untitled",
                cand.artist_name ? `— ${cand.artist_name}` : "",
                `(${formatDuration(cand.duration)}${diffLabel})`
            ].filter(Boolean);
            opt.textContent = labelParts.join(" ");
            lrclibVersionSelect.appendChild(opt);
        });
        lrclibVersionWrapper.classList.remove("d-none");
        lyricsSyncToolbar.classList.remove("d-none");
    }

    function applySelectedCover(url) {
        albumImageUrlInput.value = url || "";
        if (url) {
            manualImageInput.value = "";
            albumImagePreview.src = url;
            albumImagePreview.style.display = "block";
            albumPlaceholderText.style.display = "none";
        }
        coverCandidatesGrid.querySelectorAll(".cover-candidate-card").forEach(card => {
            card.classList.toggle("active", card.dataset.url === url);
        });
    }

    function renderCoverCandidates(candidates, selectedUrl) {
        coverCandidatesGrid.replaceChildren();
        const list = Array.isArray(candidates) ? candidates : [];
        if (!list.length) {
            coverCandidatesWrapper.classList.add("d-none");
            return;
        }
        list.forEach(item => {
            if (!item || !item.url) return;
            const btn = document.createElement("button");
            btn.type = "button";
            btn.className = "cover-candidate-card" + (item.url === selectedUrl ? " active" : "");
            btn.dataset.url = item.url;
            const displayLabel = sourceLabels[item.label] || sourceLabels[item.source] || item.label || item.source || "API";
            btn.title = `Use thumbnail from ${displayLabel}`;

            const img = document.createElement("img");
            img.src = item.url;
            img.alt = `${displayLabel} cover`;
            img.loading = "lazy";
            img.addEventListener("error", () => {
                btn.remove();
                if (!coverCandidatesGrid.children.length) {
                    coverCandidatesWrapper.classList.add("d-none");
                }
            });

            const badge = document.createElement("span");
            badge.className = "cover-candidate-badge";
            badge.textContent = displayLabel;

            btn.appendChild(img);
            btn.appendChild(badge);
            btn.addEventListener("click", () => applySelectedCover(item.url));
            coverCandidatesGrid.appendChild(btn);
        });
        coverCandidatesWrapper.classList.toggle("d-none", !coverCandidatesGrid.children.length);
    }

    function applySelectedPoster(url) {
        posterImageUrlInput.value = url || "";
        if (url) {
            posterImageInput.value = "";
            posterImagePreview.src = url;
            posterImagePreview.style.display = "block";
            posterPlaceholderText.style.display = "none";
        }
        posterCandidatesGrid.querySelectorAll(".poster-candidate-card").forEach(card => {
            card.classList.toggle("active", card.dataset.url === url);
        });
    }

    function renderPosterCandidates(candidates, selectedUrl) {
        posterCandidatesGrid.replaceChildren();
        const list = Array.isArray(candidates) ? candidates : [];
        list.forEach(item => {
            if (!item || !item.url) return;
            const btn = document.createElement("button");
            btn.type = "button";
            btn.className = "poster-candidate-card" + (item.url === selectedUrl ? " active" : "");
            btn.dataset.url = item.url;
            const displayLabel = sourceLabels[item.label] || sourceLabels[item.source]
                || item.label || item.source || "API";
            btn.title = `Use landscape poster from ${displayLabel}`;

            const img = document.createElement("img");
            img.src = item.url;
            img.alt = `${displayLabel} landscape poster`;
            img.loading = "lazy";

            const removeUnavailableCard = () => {
                const isYoutubeMax = /(?:i\.ytimg\.com|img\.youtube\.com)\/vi\/[^/]+\/maxresdefault\.jpg/i
                    .test(img.src);
                if (isYoutubeMax && !img.dataset.hqFallbackTried) {
                    img.dataset.hqFallbackTried = "true";
                    const fallbackUrl = img.src.replace(/maxresdefault\.jpg(?:\?.*)?$/i, "hqdefault.jpg");
                    if (fallbackUrl !== img.src) {
                        img.src = fallbackUrl;
                        btn.dataset.url = fallbackUrl;
                        if (posterImageUrlInput.value === item.url) {
                            posterImageUrlInput.value = fallbackUrl;
                            posterImagePreview.src = fallbackUrl;
                        }
                        return;
                    }
                }
                btn.remove();
                if (!posterCandidatesGrid.children.length) {
                    posterCandidatesWrapper.classList.add("d-none");
                }
            };
            img.addEventListener("error", removeUnavailableCard);
            img.addEventListener("load", () => {
                if (img.naturalWidth <= 120) {
                    removeUnavailableCard();
                }
            });

            const badge = document.createElement("span");
            badge.className = "poster-candidate-badge";
            badge.textContent = displayLabel;

            btn.appendChild(img);
            btn.appendChild(badge);
            btn.addEventListener("click", () => applySelectedPoster(btn.dataset.url));
            posterCandidatesGrid.appendChild(btn);
        });
        posterCandidatesWrapper.classList.toggle("d-none", !posterCandidatesGrid.children.length);
    }

    function showCanvasVideo(url) {
        if (localCanvasBlobUrl && localCanvasBlobUrl !== url) {
            URL.revokeObjectURL(localCanvasBlobUrl);
            localCanvasBlobUrl = null;
        }
        if (!url) {
            canvasVideoPreview.pause();
            canvasVideoPreview.removeAttribute("src");
            canvasVideoPreview.load();
            canvasVideoPreview.hidden = true;
            canvasVideoPlaceholder.hidden = false;
            return;
        }
        canvasVideoPreview.src = url;
        canvasVideoPreview.hidden = false;
        canvasVideoPlaceholder.hidden = true;
        canvasVideoPreview.load();
        const playPromise = canvasVideoPreview.play();
        if (playPromise && typeof playPromise.catch === "function") {
            playPromise.catch(() => {});
        }
    }

    function renderCanvasCandidates(candidates, selectedUrl) {
        canvasCandidatesPills.replaceChildren();
        const list = Array.isArray(candidates) ? candidates : [];
        list.forEach((item, index) => {
            if (!item || !item.url) return;
            const pill = document.createElement("button");
            pill.type = "button";
            pill.className = "btn btn-sm canvas-candidate-pill" + (item.url === selectedUrl ? " active" : "");
            pill.dataset.url = item.url;
            pill.textContent = item.title || `Clip ${index + 1}`;
            pill.title = `${item.source || "API"} video clip`;
            pill.addEventListener("click", () => {
                canvasVideoFileInput.value = "";
                canvasVideoUrlInput.value = item.url;
                showCanvasVideo(item.url);
                canvasCandidatesPills.querySelectorAll(".canvas-candidate-pill").forEach(candidate => {
                    candidate.classList.toggle("active", candidate === pill);
                });
            });
            canvasCandidatesPills.appendChild(pill);
        });
        canvasCandidatesWrapper.classList.toggle("d-none", !canvasCandidatesPills.children.length);
    }

    function clearCanvasVideo() {
        canvasVideoUrlInput.value = "";
        canvasVideoFileInput.value = "";
        showCanvasVideo("");
        canvasCandidatesPills.querySelectorAll(".canvas-candidate-pill").forEach(pill => {
            pill.classList.remove("active");
        });
    }

    chooseCanvasVideoButton.addEventListener("click", () => canvasVideoFileInput.click());
    clearCanvasVideoButton.addEventListener("click", clearCanvasVideo);
    canvasVideoFileInput.addEventListener("change", () => {
        const file = canvasVideoFileInput.files && canvasVideoFileInput.files[0];
        if (!file) return;
        canvasVideoUrlInput.value = "";
        if (localCanvasBlobUrl) {
            URL.revokeObjectURL(localCanvasBlobUrl);
        }
        localCanvasBlobUrl = URL.createObjectURL(file);
        showCanvasVideo(localCanvasBlobUrl);
        canvasCandidatesPills.querySelectorAll(".canvas-candidate-pill").forEach(pill => {
            pill.classList.remove("active");
        });
    });

    function setAudioPreview(
        url,
        emptyStatus = "Select a search result to load its preview audio.",
        readyStatus = "Preview audio is ready. Press play to listen."
    ) {
        stopSyncLoop();
        audioPreview.pause();
        audioPreview.removeAttribute("src");
        audioPreview.hidden = true;
        previewReadyMessage = readyStatus;
        renderedLineIndex = -2;
        if (!url) {
            audioPreviewStatus.textContent = emptyStatus;
            updateLiveLyricDisplay();
            return;
        }
        audioPreview.src = url;
        audioPreview.hidden = false;
        audioPreviewStatus.textContent = "Loading audio…";
        audioPreview.load();
        updateLiveLyricDisplay();
    }

    audioPreview.addEventListener("loadedmetadata", () => {
        audioPreviewStatus.textContent = previewReadyMessage;
        if (!document.getElementById("duration").value.trim() && isFinite(audioPreview.duration)) {
            document.getElementById("duration").value = Math.round(audioPreview.duration);
        }
    });
    audioPreview.addEventListener("play", startSyncLoop);
    audioPreview.addEventListener("pause", () => {
        stopSyncLoop();
        updateLiveLyricDisplay();
    });
    audioPreview.addEventListener("ended", () => {
        stopSyncLoop();
        updateLiveLyricDisplay();
    });
    audioPreview.addEventListener("timeupdate", updateLiveLyricDisplay);
    audioPreview.addEventListener("seeked", updateLiveLyricDisplay);
    audioPreview.addEventListener("error", () => {
        stopSyncLoop();
        audioPreviewStatus.textContent = "The audio preview could not be played in browser. The audio URL is still attached if available.";
    });

    async function request(payload) {
        const response = await fetch("music_ingestion.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": csrfInput.value
            },
            body: JSON.stringify(payload)
        });
        const responseBody = await response.text();
        let data;
        try {
            data = JSON.parse(responseBody);
        } catch (error) {
            const bodyPreview = responseBody.replace(/\s+/g, " ").slice(0, 240);
            throw new Error(
                `Server returned non-JSON response (HTTP ${response.status}).`
                + (bodyPreview ? ` ${bodyPreview}` : "")
            );
        }
        if (!response.ok || !data.success) {
            throw new Error(data.error || "The music service request failed.");
        }
        return data;
    }

    function normalizeArtistName(name) {
        const cleaned = String(name || "")
            .normalize("NFKC")
            .toLocaleLowerCase()
            .replace(/[^\p{L}\p{N}\s]+/gu, "")
            .trim()
            .replace(/\s+/g, " ");
        return cleaned.replace(/(^|\s)(\p{L})\s+(?=\p{L}(?![\p{L}\p{N}]))/gu, "$1$2");
    }

    const pendingMissingItems = window.singitPendingMissingItems;

    function setPendingCount(category, count) {
        pendingMissingItems[category] = Math.max(0, count);
        window.updateSingitPendingLock();
    }

    function resolvePendingItem(category) {
        setPendingCount(category, pendingMissingItems[category] - 1);
    }

    function clearMissingEntityPanels() {
        missingLookupVersion++;
        missingItemsGeneration++;
        missingSingerRows = [];
        missingGenreRows = [];
        missingLanguageRows = [];
        missingSingersPanel.classList.add("d-none");
        missingGenresPanel.classList.add("d-none");
        missingLanguagesPanel.classList.add("d-none");
        missingSingersStatus.textContent = "";
        missingGenresStatus.textContent = "";
        missingLanguagesStatus.textContent = "";
        missingSingersList.replaceChildren();
        missingGenresList.replaceChildren();
        missingLanguagesList.replaceChildren();
        setPendingCount("singers", 0);
        setPendingCount("genres", 0);
        setPendingCount("languages", 0);
    }

    function splitMetadataNames(value) {
        const values = Array.isArray(value) ? value : [value];
        const unique = new Map();
        values.forEach(item => {
            String(item || "").split(/[,/;|]+/).forEach(part => {
                const name = part.trim();
                const normalized = normalizeArtistName(name);
                if (name && normalized && !unique.has(normalized)) {
                    unique.set(normalized, name);
                }
            });
        });
        return Array.from(unique.values());
    }

    function finishMissingSinger(row, label) {
        if (row.handled) return;
        row.handled = true;
        resolvePendingItem("singers");
        const message = document.createElement("span");
        message.className = label.indexOf("Inserted") === 0 ? "missing-singer-success" : "text-muted";
        message.textContent = label;
        row.card.replaceChildren(message);
        if (missingSingerRows.length && missingSingerRows.every(item => item.handled)) {
            missingSingersStatus.textContent = "All detected singers have been handled.";
            window.setTimeout(() => missingSingersPanel.classList.add("d-none"), 1000);
        }
    }

    function addArtistCheckbox(artist) {
        const dropdown = document.getElementById("custom-dropdown-list-artist");
        let checkbox = Array.from(dropdown.querySelectorAll(".artist-checkbox"))
            .find(item => item.value === String(artist.arid));
        if (!checkbox) {
            const label = document.createElement("label");
            label.className = "checkbox-item";
            checkbox = document.createElement("input");
            checkbox.type = "checkbox";
            checkbox.value = String(artist.arid);
            checkbox.dataset.name = String(artist.name || "");
            checkbox.className = "artist-checkbox";

            const image = document.createElement("img");
            image.className = "dropdown-img artist-img";
            image.alt = "";
            image.src = artist.photo || "favicon_1.png";

            const name = document.createElement("span");
            name.textContent = String(artist.name || "");
            label.append(checkbox, image, name);
            dropdown.appendChild(label);
        }
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event("change", {bubbles: true}));
    }

    async function addMissingSinger(row, button) {
        if (row.saving || row.handled) return;
        const name = row.nameInput.value.trim();
        if (!name) {
            row.error.textContent = "Enter a singer name.";
            return;
        }
        row.saving = true;
        button.disabled = true;
        if (row.removeButton) row.removeButton.disabled = true;
        row.error.textContent = "Saving singer…";
        try {
            const formData = new FormData();
            formData.append("csrf_token", csrfInput.value);
            formData.append("name", name);
            formData.append("description", row.bioInput.value.trim());
            if (row.photoFile) {
                formData.append("photoFile", row.photoFile);
            } else if (row.photoUrl) {
                formData.append("photoUrl", row.photoUrl);
            }
            const response = await fetch("../flutter_crud/quickAddArtist.php", {
                method: "POST",
                body: formData,
                credentials: "same-origin"
            });
            if (row.generation !== missingItemsGeneration) return;
            const body = await response.text();
            let data;
            try {
                data = JSON.parse(body);
            } catch (error) {
                throw new Error(`Singer save returned a non-JSON response (HTTP ${response.status}).`);
            }
            if (!response.ok || !data.success || !data.artist) {
                throw new Error(data.error || "Unable to save this singer.");
            }
            addArtistCheckbox(data.artist);
            finishMissingSinger(row, "Inserted & Selected ✓");
        } catch (error) {
            row.error.textContent = error.message || "Unable to save this singer.";
            button.disabled = false;
            if (row.removeButton) row.removeButton.disabled = false;
        } finally {
            row.saving = false;
        }
    }

    function createMissingSingerCard(name, artistData) {
        const card = document.createElement("div");
        card.className = "missing-singer-card";
        const row = {
            card,
            generation: missingItemsGeneration,
            handled: false,
            saving: false,
            photoUrl: "",
            photoFile: null
        };

        const header = document.createElement("div");
        header.className = "d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2";
        const title = document.createElement("strong");
        title.textContent = `Singer: ${name}`;
        const buttons = document.createElement("div");
        buttons.className = "d-flex gap-2";
        const addButton = document.createElement("button");
        addButton.type = "button";
        addButton.className = "btn btn-sm btn-primary";
        addButton.textContent = "Insert Singer / Add & Select";
        const dismissButton = document.createElement("button");
        dismissButton.type = "button";
        dismissButton.className = "btn btn-sm btn-outline-secondary";
        dismissButton.textContent = "Remove";
        row.removeButton = dismissButton;
        buttons.append(addButton, dismissButton);
        header.append(title, buttons);

        const nameLabel = document.createElement("label");
        nameLabel.className = "small text-muted d-block mb-1";
        nameLabel.textContent = "Singer name";
        row.nameInput = document.createElement("input");
        row.nameInput.type = "text";
        row.nameInput.maxLength = 20;
        row.nameInput.className = "form-control music-input mb-2";
        row.nameInput.value = name;
        nameLabel.appendChild(row.nameInput);

        const bioLabel = document.createElement("label");
        bioLabel.className = "small text-muted d-block mb-1";
        bioLabel.textContent = "Description (optional)";
        row.bioInput = document.createElement("textarea");
        row.bioInput.maxLength = 500;
        row.bioInput.rows = 2;
        row.bioInput.className = "form-control music-input mb-2";
        row.bioInput.value = artistData.bio || "";
        bioLabel.appendChild(row.bioInput);

        const photoTitle = document.createElement("div");
        photoTitle.className = "small text-muted mb-1";
        photoTitle.textContent = "Singer Photo Options";
        const photoGrid = document.createElement("div");
        photoGrid.className = "missing-singer-photo-grid mb-2";
        const candidates = Array.isArray(artistData.photo_candidates) ? artistData.photo_candidates : [];
        const loadResults = new Array(candidates.length).fill(null);
        const candidateOptions = new Array(candidates.length).fill(null);
        let pendingImages = candidates.length;
        let userPickedPhoto = false;

        const selectPhoto = (url, button, userSelection) => {
            row.photoUrl = url;
            row.photoFile = null;
            userPickedPhoto = userSelection || userPickedPhoto;
            photoGrid.querySelectorAll(".missing-singer-photo-option").forEach(option => {
                option.classList.toggle("active", option === button);
            });
            uploadStatus.textContent = "";
            if (photoFileInput) photoFileInput.value = "";
        };

        candidates.forEach((candidate, index) => {
            if (!candidate || !candidate.url) {
                loadResults[index] = false;
                pendingImages--;
                return;
            }
            const option = document.createElement("button");
            option.type = "button";
            option.className = "missing-singer-photo-option";
            candidateOptions[index] = option;
            option.title = candidate.source || "Photo";
            const image = document.createElement("img");
            image.alt = `${candidate.source || "API"} singer photo`;
            image.src = candidate.url;
            const source = document.createElement("span");
            source.textContent = candidate.source || "API";
            option.append(image, source);
            option.addEventListener("click", () => selectPhoto(candidate.url, option, true));
            const markLoaded = success => {
                if (loadResults[index] !== null) return;
                loadResults[index] = success;
                pendingImages--;
                if (!success) option.remove();
                if (pendingImages === 0 && !userPickedPhoto && !row.photoUrl) {
                    const firstWorking = loadResults.findIndex(result => result === true);
                    if (firstWorking >= 0) {
                        const firstOption = candidateOptions[firstWorking];
                        selectPhoto(candidates[firstWorking].url, firstOption, false);
                    }
                }
            };
            image.addEventListener("load", () => markLoaded(true), {once: true});
            image.addEventListener("error", () => markLoaded(false), {once: true});
            photoGrid.appendChild(option);
        });

        const uploadControls = document.createElement("div");
        uploadControls.className = "d-flex align-items-center flex-wrap gap-2";
        const uploadButton = document.createElement("button");
        uploadButton.type = "button";
        uploadButton.className = "btn btn-sm btn-outline-light";
        uploadButton.textContent = "Upload Photo";
        const uploadStatus = document.createElement("small");
        uploadStatus.className = "text-muted";
        const photoFileInput = document.createElement("input");
        photoFileInput.type = "file";
        photoFileInput.accept = "image/*";
        photoFileInput.hidden = true;
        uploadButton.addEventListener("click", () => photoFileInput.click());
        photoFileInput.addEventListener("change", () => {
            const file = photoFileInput.files && photoFileInput.files[0];
            if (!file) return;
            row.photoFile = file;
            row.photoUrl = "";
            userPickedPhoto = true;
            photoGrid.querySelectorAll(".missing-singer-photo-option").forEach(option => {
                option.classList.remove("active");
            });
            uploadStatus.textContent = file.name;
        });
        uploadControls.append(uploadButton, uploadStatus, photoFileInput);

        row.error = document.createElement("small");
        row.error.className = "d-block text-danger mt-2";
        addButton.addEventListener("click", () => addMissingSinger(row, addButton));
        dismissButton.addEventListener("click", () => finishMissingSinger(row, "Dismissed"));
        card.append(header, nameLabel, bioLabel, photoTitle, photoGrid, uploadControls, row.error);
        if (candidates.length === 0) {
            row.error.textContent = "No online photo options were found. You can still add the singer or upload a photo.";
        }
        return row;
    }

    async function showMissingSingers(names, hints) {
        const lookupVersion = ++missingLookupVersion;
        missingSingerRows = [];
        setPendingCount("singers", names.length);
        missingSingersList.replaceChildren();
        if (!names.length) {
            missingSingersPanel.classList.add("d-none");
            missingSingersStatus.textContent = "";
            return;
        }
        missingSingersPanel.classList.remove("d-none");
        missingSingersStatus.textContent = "Finding singer biographies and photo options…";
        let artistResults = [];
        let lookupError = "";
        try {
            for (let index = 0; index < names.length; index += 5) {
                const data = await request({
                    action: "artist_lookup",
                    names: names.slice(index, index + 5),
                    hints: hints || {}
                });
                if (lookupVersion !== missingLookupVersion) return;
                artistResults = artistResults.concat(Array.isArray(data.artists) ? data.artists : []);
            }
        } catch (error) {
            lookupError = error.message || "Singer lookup failed.";
        }
        if (lookupVersion !== missingLookupVersion) return;
        const resultByName = new Map(artistResults.map(artist => [normalizeArtistName(artist.name), artist]));
        missingSingerRows = names.map(name => {
            const data = resultByName.get(normalizeArtistName(name)) || {
                name,
                bio: "",
                photo_candidates: []
            };
            const row = createMissingSingerCard(name, data);
            missingSingersList.appendChild(row.card);
            return row;
        });
        missingSingersStatus.textContent = lookupError
            ? `${lookupError} You can still add a singer manually.`
            : `${names.length} singer${names.length === 1 ? "" : "s"} not found in the artist list.`;
    }

    function taxonomySettings(type) {
        return type === "genre"
            ? {
                label: "Genre",
                plural: "genres",
                idKey: "gid",
                maxLength: 10,
                panel: missingGenresPanel,
                status: missingGenresStatus,
                list: missingGenresList,
                rows: "genres",
                endpoint: "../flutter_crud/quickAddGenre.php"
            }
            : {
                label: "Language",
                plural: "languages",
                idKey: "lid",
                maxLength: 15,
                panel: missingLanguagesPanel,
                status: missingLanguagesStatus,
                list: missingLanguagesList,
                rows: "languages",
                endpoint: "../flutter_crud/quickAddLanguage.php"
            };
    }

    function addTaxonomyCheckbox(type, item) {
        const settings = taxonomySettings(type);
        const dropdown = document.getElementById(`custom-dropdown-list-${type}`);
        let checkbox = Array.from(dropdown.querySelectorAll(`.${type}-checkbox`))
            .find(input => input.value === String(item[settings.idKey]));
        if (!checkbox) {
            const label = document.createElement("label");
            label.className = "checkbox-item";
            checkbox = document.createElement("input");
            checkbox.type = "checkbox";
            checkbox.value = String(item[settings.idKey]);
            checkbox.dataset.name = String(item.name || "");
            checkbox.className = `${type}-checkbox`;

            const image = document.createElement("img");
            image.className = "dropdown-img genre-lang-img";
            image.alt = "";
            image.src = item.image || "favicon_1.png";

            const name = document.createElement("span");
            name.textContent = String(item.name || "");
            label.append(checkbox, image, name);
            dropdown.appendChild(label);
        }
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event("change", {bubbles: true}));
    }

    function finishMissingTaxonomy(row, type, messageText) {
        if (row.handled) return;
        row.handled = true;
        resolvePendingItem(type === "genre" ? "genres" : "languages");
        const message = document.createElement("span");
        message.className = messageText.indexOf("Inserted") === 0
            ? "missing-singer-success"
            : "text-muted";
        message.textContent = messageText;
        row.card.replaceChildren(message);
        const settings = taxonomySettings(type);
        const rows = type === "genre" ? missingGenreRows : missingLanguageRows;
        if (rows.length && rows.every(item => item.handled)) {
            settings.status.textContent = `All detected ${settings.plural} have been handled.`;
            window.setTimeout(() => settings.panel.classList.add("d-none"), 1000);
        }
    }

    async function insertMissingTaxonomy(row, type, button) {
        if (row.saving || row.handled) return;
        const settings = taxonomySettings(type);
        const name = row.nameInput.value.trim();
        if (!name) {
            row.error.textContent = `Enter a ${settings.label.toLowerCase()} name.`;
            return;
        }
        row.saving = true;
        button.disabled = true;
        row.removeButton.disabled = true;
        row.error.textContent = `Saving ${settings.label.toLowerCase()}…`;
        try {
            const formData = new FormData();
            formData.append("csrf_token", csrfInput.value);
            formData.append("name", name);
            if (row.imageFile) {
                formData.append("imageFile", row.imageFile);
            }
            const response = await fetch(settings.endpoint, {
                method: "POST",
                body: formData,
                credentials: "same-origin"
            });
            if (row.generation !== missingItemsGeneration) return;
            const body = await response.text();
            let data;
            try {
                data = JSON.parse(body);
            } catch (error) {
                throw new Error(`${settings.label} save returned a non-JSON response (HTTP ${response.status}).`);
            }
            const item = data[type];
            if (!response.ok || !data.success || !item) {
                throw new Error(data.error || `Unable to save this ${settings.label.toLowerCase()}.`);
            }
            addTaxonomyCheckbox(type, item);
            finishMissingTaxonomy(row, type, `Inserted & Selected ✓`);
        } catch (error) {
            row.error.textContent = error.message || `Unable to save this ${settings.label.toLowerCase()}.`;
            button.disabled = false;
            row.removeButton.disabled = false;
        } finally {
            row.saving = false;
        }
    }

    function createMissingTaxonomyCard(type, name) {
        const settings = taxonomySettings(type);
        const card = document.createElement("div");
        card.className = "missing-taxonomy-card";
        const row = {
            card,
            generation: missingItemsGeneration,
            handled: false,
            saving: false,
            imageFile: null
        };
        const header = document.createElement("div");
        header.className = "d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2";
        const title = document.createElement("strong");
        title.textContent = `${settings.label}: ${name}`;
        const actions = document.createElement("div");
        actions.className = "d-flex gap-2";
        const insertButton = document.createElement("button");
        insertButton.type = "button";
        insertButton.className = "btn btn-sm btn-primary";
        insertButton.textContent = `Insert ${settings.label}`;
        const removeButton = document.createElement("button");
        removeButton.type = "button";
        removeButton.className = "btn btn-sm btn-outline-secondary";
        removeButton.textContent = "Remove";
        row.removeButton = removeButton;
        actions.append(insertButton, removeButton);
        header.append(title, actions);

        const nameLabel = document.createElement("label");
        nameLabel.className = "small text-muted d-block mb-1";
        nameLabel.textContent = `${settings.label} name`;
        row.nameInput = document.createElement("input");
        row.nameInput.type = "text";
        row.nameInput.maxLength = settings.maxLength;
        row.nameInput.className = "form-control music-input mb-2";
        row.nameInput.value = name;
        nameLabel.appendChild(row.nameInput);

        const imageControls = document.createElement("div");
        imageControls.className = "d-flex align-items-center flex-wrap gap-2";
        const imageInput = document.createElement("input");
        imageInput.type = "file";
        imageInput.accept = "image/*";
        imageInput.hidden = true;
        const imageButton = document.createElement("button");
        imageButton.type = "button";
        imageButton.className = "btn btn-sm btn-outline-light";
        imageButton.textContent = "Upload Image (Optional)";
        const imageStatus = document.createElement("small");
        imageStatus.className = "text-muted";
        imageButton.addEventListener("click", () => imageInput.click());
        imageInput.addEventListener("change", () => {
            const file = imageInput.files && imageInput.files[0];
            if (!file) return;
            row.imageFile = file;
            imageStatus.textContent = file.name;
        });
        imageControls.append(imageButton, imageStatus, imageInput);

        row.error = document.createElement("small");
        row.error.className = "d-block text-danger mt-2";
        insertButton.addEventListener("click", () => insertMissingTaxonomy(row, type, insertButton));
        removeButton.addEventListener("click", () => finishMissingTaxonomy(row, type, "Removed from this song."));
        card.append(header, nameLabel, imageControls, row.error);
        return row;
    }

    function showMissingTaxonomy(type, names) {
        const settings = taxonomySettings(type);
        const rows = type === "genre" ? missingGenreRows : missingLanguageRows;
        rows.length = 0;
        settings.list.replaceChildren();
        setPendingCount(settings.rows, names.length);
        if (!names.length) {
            settings.panel.classList.add("d-none");
            settings.status.textContent = "";
            return;
        }
        settings.panel.classList.remove("d-none");
        settings.status.textContent = `${names.length} missing ${settings.label.toLowerCase()}${names.length === 1 ? "" : "s"}; insert or remove each one.`;
        names.forEach(name => {
            const row = createMissingTaxonomyCard(type, name);
            rows.push(row);
            settings.list.appendChild(row.card);
        });
    }

    dismissMissingSingersPanel.addEventListener("click", () => {
        missingSingersPanel.classList.add("d-none");
    });

    function showResults(items, warnings = []) {
        results.replaceChildren();
        if (!items.length) {
            status.textContent = warnings.length
                ? `No matches found. ${warnings.join(" ")}`
                : "No matches found. You can still enter the song manually.";
            return;
        }
        results.classList.remove("d-none");
        const providerName = sourceLabels[items[0].source] || items[0].source;
        const warningSuffix = warnings.length ? ` (${warnings.join(" ")})` : "";
        status.textContent = `Found ${items.length} ${providerName} match(es). Choose one to fetch full song & lyrics.${warningSuffix}`;
        items.forEach(item => {
            const option = document.createElement("button");
            option.type = "button";
            option.className = "list-group-item list-group-item-action text-start";
            option.setAttribute("role", "option");
            option.textContent = `${item.title} — ${(item.singers || []).join(", ") || "Unknown artist"}`
                + ` · ${item.album || "Unknown album"} · ${formatDuration(item.duration)} · ${sourceLabels[item.source] || item.source}`;
            option.addEventListener("click", () => loadDetails(item));
            results.appendChild(option);
        });
    }

    function resetAutoFillUi() {
        clearMissingEntityPanels();
        audioUrlInput.value = "";
        audioLicenseInput.value = "";
        if (originalAudioLabel) {
            originalAudioLabel.textContent = "No original audio file attached.";
        }
        lrclibCandidates = [];
        lrclibVersionWrapper.classList.add("d-none");
        lyricsSyncToolbar.classList.add("d-none");
        lyricsModeBadge.classList.add("d-none");
        coverCandidatesWrapper.classList.add("d-none");
        coverCandidatesGrid.replaceChildren();
        posterImageUrlInput.value = "";
        posterCandidatesWrapper.classList.add("d-none");
        posterCandidatesGrid.replaceChildren();
        posterImagePreview.removeAttribute("src");
        posterImagePreview.style.display = "none";
        posterPlaceholderText.style.display = "";
        clearCanvasVideo();
        canvasCandidatesWrapper.classList.add("d-none");
        canvasCandidatesPills.replaceChildren();
    }

    async function search(query, version) {
        status.textContent = "Searching JioSaavn mirrors, then iTunes, Deezer, Piped, and Audius…";
        try {
            const data = await request({action: "search", query});
            if (version !== requestVersion) return;
            showResults(Array.isArray(data.results) ? data.results : [], data.warnings || []);
        } catch (error) {
            if (version === requestVersion) {
                setAudioPreview("");
                status.textContent = error.message;
            }
        }
    }

    function searchCurrentTitle() {
        window.clearTimeout(searchTimer);
        clearMissingEntityPanels();
        setAudioPreview("", "Select a result below to load its audio.");
        const query = titleInput.value.trim();
        const version = ++requestVersion;
        results.replaceChildren();
        results.classList.add("d-none");
        if (query.length < 2) {
            status.textContent = query ? "Enter at least 2 characters to search." : "";
            return;
        }
        search(query, version);
    }

    function selectMatches(selector, names) {
        const normalized = new Set(names.map(normalizeArtistName).filter(Boolean));
        let matchedCount = 0;
        const inputs = document.querySelectorAll(selector);
        inputs.forEach(input => {
            const label = normalizeArtistName(input.dataset.name);
            const shouldCheck = normalized.has(label);
            if (input.checked !== shouldCheck) {
                input.checked = shouldCheck;
                input.dispatchEvent(new Event("change", {bubbles: true}));
            }
            if (shouldCheck) {
                matchedCount++;
            }
        });
        return matchedCount;
    }

    async function loadDetails(selection) {
        const version = ++requestVersion;
        results.classList.add("d-none");
        resetAutoFillUi();
        setAudioPreview("", "Loading full audio…");
        status.textContent = "Fetching full song, synced lyrics, thumbnails, and metadata…";
        try {
            const data = await request({action: "details", selection});
            if (version !== requestVersion) return;
            const song = data.song || {};
            document.getElementById("trackName").value = song.title || "";
            document.getElementById("albumName").value = song.album || "";
            document.getElementById("duration").value = song.duration_sec || "";
            plainLyricsInput.value = song.plain_lyrics || "";

            populateLrclibVersions(song.lrclib_candidates || []);
            setSyncedLyricsBase(song.synced_lyrics || "");

            audioUrlInput.value = song.audio_url || "";
            audioLicenseInput.value = song.audio_license && song.audio_url
                ? JSON.stringify(song.audio_license)
                : "";

            const audioSourceName = sourceLabels[song.audio_source] || song.audio_source || "provider";
            if (originalAudioLabel) {
                originalAudioLabel.textContent = song.audio_url
                    ? `Full audio ready from ${audioSourceName} (will save on Insert)`
                    : "No original audio file attached — select a file manually.";
            }

            const previewUrl = song.audio_url || song.preview_url || "";
            const readyMsg = song.audio_url
                ? `Full audio from ${audioSourceName} is ready. Press play to verify lyric sync.`
                : `30s preview from ${sourceLabels[song.preview_source] || song.preview_source || "provider"} only — attach full audio manually.`;
            setAudioPreview(
                previewUrl,
                "No playable audio or preview was returned for this song.",
                readyMsg
            );

            // Cover Art + Multi-API Thumbnail Picker
            const coverCandidates = Array.isArray(song.cover_candidates) ? song.cover_candidates : [];
            const initialCover = song.cover_url || (coverCandidates[0] ? coverCandidates[0].url : "");
            renderCoverCandidates(coverCandidates, initialCover);
            if (initialCover) {
                applySelectedCover(initialCover);
            }

            const posterCandidates = Array.isArray(song.poster_candidates) ? song.poster_candidates : [];
            const initialPoster = song.fanart_url || (posterCandidates[0] && posterCandidates[0].url) || "";
            renderPosterCandidates(posterCandidates, initialPoster);
            if (initialPoster) {
                applySelectedPoster(initialPoster);
            }

            const canvasCandidates = Array.isArray(song.canvas_candidates) ? song.canvas_candidates : [];
            const initialCanvasUrl = song.canvas_url
                || (canvasCandidates[0] && canvasCandidates[0].url)
                || "";
            renderCanvasCandidates(canvasCandidates, initialCanvasUrl);
            if (initialCanvasUrl) {
                canvasVideoUrlInput.value = initialCanvasUrl;
                showCanvasVideo(initialCanvasUrl);
                const initialPill = [...canvasCandidatesPills.querySelectorAll(".canvas-candidate-pill")]
                    .find(pill => pill.dataset.url === initialCanvasUrl);
                if (initialPill) {
                    initialPill.classList.add("active");
                }
            }

            const singerNamesByNormalized = new Map();
            (song.singers || []).forEach(name => {
                const normalizedName = normalizeArtistName(name);
                if (normalizedName && !singerNamesByNormalized.has(normalizedName)) {
                    singerNamesByNormalized.set(normalizedName, String(name).trim());
                }
            });
            const detectedSingerNames = Array.from(singerNamesByNormalized.values());
            const detectedGenres = splitMetadataNames(song.genre);
            const detectedLanguages = splitMetadataNames(song.language);
            const matchedArtists = selectMatches(".artist-checkbox", detectedSingerNames);
            selectMatches(".genre-checkbox", detectedGenres);
            selectMatches(".language-checkbox", detectedLanguages);
            const existingArtistNames = new Set(Array.from(document.querySelectorAll(".artist-checkbox"))
                .map(input => normalizeArtistName(input.dataset.name))
                .filter(Boolean));
            const existingGenreNames = new Set(Array.from(document.querySelectorAll(".genre-checkbox"))
                .map(input => normalizeArtistName(input.dataset.name))
                .filter(Boolean));
            const existingLanguageNames = new Set(Array.from(document.querySelectorAll(".language-checkbox"))
                .map(input => normalizeArtistName(input.dataset.name))
                .filter(Boolean));
            const missingSingers = detectedSingerNames.filter(name =>
                !existingArtistNames.has(normalizeArtistName(name))
            );
            const missingGenres = detectedGenres.filter(name =>
                !existingGenreNames.has(normalizeArtistName(name))
            );
            const missingLanguages = detectedLanguages.filter(name =>
                !existingLanguageNames.has(normalizeArtistName(name))
            );
            void showMissingSingers(missingSingers, song.singer_hints || {});
            showMissingTaxonomy("genre", missingGenres);
            showMissingTaxonomy("language", missingLanguages);

            const ingredientSources = data.ingredient_sources || {};
            const sourceParts = Object.entries(ingredientSources)
                .filter(([, providers]) => providers && providers.length)
                .map(([ingredient, providers]) =>
                    `${ingredient}: ${providers.map(p => sourceLabels[p] || p).join(", ")}`
                );

            const statusParts = [
                sourceParts.length ? sourceParts.join(" | ") : "No provider returned song details."
            ];
            if (song.sync_confidence) {
                statusParts.push(`Sync: ${song.sync_confidence}.`);
            }
            if (data.missing_fields && data.missing_fields.length) {
                statusParts.push(`Missing: ${data.missing_fields.join(", ")}.`);
            }

            const detectedHints = [];
            if ((song.singers || []).length && matchedArtists === 0) {
                detectedHints.push(`Artists: ${song.singers.join(", ")}`);
            }
            if (missingGenres.length) {
                detectedHints.push(`Genres: ${missingGenres.join(", ")}`);
            }
            if (missingLanguages.length) {
                detectedHints.push(`Languages: ${missingLanguages.join(", ")}`);
            }
            if (detectedHints.length) {
                statusParts.push(`Detected (not in DB dropdowns yet): ${detectedHints.join(" · ")}.`);
            }

            status.textContent = [...statusParts, ...(data.warnings || [])].join(" ");
        } catch (error) {
            if (version === requestVersion) {
                setAudioPreview("");
                status.textContent = error.message;
            }
        }
    }

    titleInput.addEventListener("input", () => {
        window.clearTimeout(searchTimer);
        setAudioPreview("", "Search for a song, then select a result to load its audio.");
        const query = titleInput.value.trim();
        const version = ++requestVersion;
        results.replaceChildren();
        results.classList.add("d-none");
        if (query.length < 2) {
            status.textContent = query ? "Enter at least 2 characters to search." : "";
            return;
        }
        status.textContent = "Waiting 2 seconds before searching… (or press Enter / click Search Song)";
        searchTimer = window.setTimeout(() => search(query, version), 2000);
    });
    titleInput.addEventListener("keydown", event => {
        if (event.key === "Enter") {
            event.preventDefault();
            searchCurrentTitle();
        }
    });
    searchButton.addEventListener("click", searchCurrentTitle);
})();
</script>

<?php
include('fff.php');
?>
