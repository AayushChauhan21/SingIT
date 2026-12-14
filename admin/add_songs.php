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

                    <div class="col-12">
                        <div class="field-title">Synced Lyrics Verbatim Transcripts</div>
                        <textarea name="syncedLyrics" id="syncedLyrics" rows="4"
                            placeholder="Paste or synchronize track lyrical transcripts workspace..."
                            class="form-control music-input" style="min-height: 120px; resize: vertical;"></textarea>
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
                        <div class="field-title">Selected Song Preview</div>
                        <audio id="catalogAudioPreview" controls preload="none" class="w-100"
                            aria-label="Preview selected song audio" hidden></audio>
                        <small id="audioPreviewStatus" class="text-muted">Select a search result to preview its audio.</small>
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

const linkContainerToInput = (frameId, inputId, previewImgId, placeholderId) => {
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
            };
            reader.readAsDataURL(input.files[0]);
        }
    });
};

linkContainerToInput('trigger_manualImage', 'manualImage', 'albumImagePreview', 'albumPlaceholderText');
linkContainerToInput('trigger_posterImage', 'posterImage', 'posterImagePreview', 'posterPlaceholderText');

document.getElementById("form1").addEventListener("submit", function(e) {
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
    const originalAudioLabel = document.getElementById("custom-text_original");
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    if (!titleInput || !searchButton || !status || !results || !audioPreview
        || !audioPreviewStatus || !audioUrlInput || !audioLicenseInput || !csrfInput) {
        console.error("Song search controls or CSRF token are missing.");
        return;
    }

    let searchTimer = null;
    let requestVersion = 0;
    let previewReadyMessage = "Preview audio is ready. Press play to listen.";

    const sourceLabels = {
        jiosaavn: "JioSaavn",
        piped: "Piped (YT Music)",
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

    function setAudioPreview(
        url,
        emptyStatus = "Select a search result to load its preview audio.",
        readyStatus = "Preview audio is ready. Press play to listen."
    ) {
        audioPreview.pause();
        audioPreview.removeAttribute("src");
        audioPreview.hidden = true;
        previewReadyMessage = readyStatus;
        if (!url) {
            audioPreviewStatus.textContent = emptyStatus;
            return;
        }
        audioPreview.src = url;
        audioPreview.hidden = false;
        audioPreviewStatus.textContent = "Loading audio…";
        audioPreview.load();
    }

    audioPreview.addEventListener("loadedmetadata", () => {
        audioPreviewStatus.textContent = previewReadyMessage;
    });
    audioPreview.addEventListener("error", () => {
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
                + ` · ${item.album || "Unknown album"} · ${item.duration || "?"} sec · ${sourceLabels[item.source] || item.source}`;
            option.addEventListener("click", () => loadDetails(item));
            results.appendChild(option);
        });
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
        audioUrlInput.value = "";
        audioLicenseInput.value = "";
        if (originalAudioLabel) {
            originalAudioLabel.textContent = "No original audio file attached.";
        }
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
        const normalized = names.map(name => name.trim().toLowerCase()).filter(Boolean);
        let matchedCount = 0;
        const inputs = document.querySelectorAll(selector);
        inputs.forEach(input => {
            const label = (input.dataset.name || "").trim().toLowerCase();
            const shouldCheck = normalized.includes(label);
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
        setAudioPreview("", "Loading full audio…");
        status.textContent = "Fetching full song, synced lyrics, and metadata…";
        try {
            const data = await request({action: "details", selection});
            if (version !== requestVersion) return;
            const song = data.song || {};
            document.getElementById("trackName").value = song.title || "";
            document.getElementById("albumName").value = song.album || "";
            document.getElementById("duration").value = song.duration_sec || "";
            document.getElementById("syncedLyrics").value = song.synced_lyrics || "";
            document.getElementById("plainLyrics").value = song.plain_lyrics || "";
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
                ? `Full audio from ${audioSourceName} is ready. Press play to listen.`
                : `30s preview from ${sourceLabels[song.preview_source] || song.preview_source || "provider"} only — attach full audio manually.`;
            setAudioPreview(
                previewUrl,
                "No playable audio or preview was returned for this song.",
                readyMsg
            );

            document.getElementById("albumImageUrl").value = song.cover_url || "";
            document.getElementById("posterImageUrl").value = song.fanart_url || "";
            const preview = document.getElementById("albumImagePreview");
            const placeholder = document.getElementById("albumPlaceholderText");
            if (song.cover_url) {
                preview.src = song.cover_url;
                preview.style.display = "block";
                placeholder.style.display = "none";
            }
            if (song.fanart_url) {
                const posterPreview = document.getElementById("posterImagePreview");
                posterPreview.src = song.fanart_url;
                posterPreview.style.display = "block";
                document.getElementById("posterPlaceholderText").style.display = "none";
            }

            const matchedArtists = selectMatches(".artist-checkbox", song.singers || []);
            const matchedGenres = selectMatches(".genre-checkbox", song.genre ? [song.genre] : []);
            const matchedLanguages = selectMatches(".language-checkbox", song.language ? [song.language] : []);

            const ingredientSources = data.ingredient_sources || {};
            const sourceParts = Object.entries(ingredientSources)
                .filter(([, providers]) => providers && providers.length)
                .map(([ingredient, providers]) =>
                    `${ingredient}: ${providers.map(p => sourceLabels[p] || p).join(", ")}`
                );

            const statusParts = [
                sourceParts.length ? sourceParts.join(" | ") : "No provider returned song details."
            ];
            if (data.missing_fields && data.missing_fields.length) {
                statusParts.push(`Missing: ${data.missing_fields.join(", ")}.`);
            }

            const detectedHints = [];
            if ((song.singers || []).length && matchedArtists === 0) {
                detectedHints.push(`Artists: ${song.singers.join(", ")}`);
            }
            if (song.genre && matchedGenres === 0) {
                detectedHints.push(`Genre: ${song.genre}`);
            }
            if (song.language && matchedLanguages === 0) {
                detectedHints.push(`Language: ${song.language}`);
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
        audioUrlInput.value = "";
        audioLicenseInput.value = "";
        if (originalAudioLabel) {
            originalAudioLabel.textContent = "No original audio file attached.";
        }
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