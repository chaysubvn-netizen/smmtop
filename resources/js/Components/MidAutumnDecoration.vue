<script setup>
import { AudioMutedOutlined, SoundOutlined } from "@ant-design/icons-vue";
import { onBeforeUnmount, onMounted, ref } from "vue";

defineProps({
    hasSupportWidget: Boolean,
    hasMobileFooter: Boolean,
});

const decorations = [
    {
        position: "left",
        src: "/images/mid-autumn/lantern-branch-left.png",
    },
    {
        position: "right",
        src: "/images/mid-autumn/moon-lantern-right.png",
    },
    {
        position: "bottom",
        src: "/images/mid-autumn/lantern-procession-bottom.png",
    },
];

const musicUrl =
    "https://dl.dropboxusercontent.com/scl/fi/jzv8gpu8px3o5uxl3hk93/NONSTOP-NH-C-TRUNG-THU-REMIX-2025-NH-C-TRUNG-THU-REMIX-HAY-NH-T-LK-NH-C-TRUNG-THU-REMIX-2025-FNLu5IIXjp0.mp3?rlkey=m1lgyjjwk2ea57a2f3ngsrg0l&dl=0";
const enabledStorageKey = "mid-autumn-music-enabled";
const progressStorageKey = "mid-autumn-music-progress";
const audioElement = ref(null);
const isPlaying = ref(false);
const playbackError = ref(false);
let lastSavedSecond = -1;

const readStorage = (storage, key) => {
    try {
        return storage.getItem(key);
    } catch {
        return null;
    }
};

const writeStorage = (storage, key, value) => {
    try {
        storage.setItem(key, value);
    } catch {
        // Playback remains functional when storage is unavailable.
    }
};

const musicEnabled = ref(
    typeof window !== "undefined"
        ? readStorage(window.localStorage, enabledStorageKey) !== "false"
        : true,
);

const playMusic = async (rememberChoice = false) => {
    if (!audioElement.value) return;

    try {
        await audioElement.value.play();
        playbackError.value = false;
        musicEnabled.value = true;
        if (rememberChoice) {
            writeStorage(window.localStorage, enabledStorageKey, "true");
        }
    } catch (error) {
        isPlaying.value = false;
        if (error?.name !== "NotAllowedError") playbackError.value = true;
    }
};

const pauseMusic = () => {
    audioElement.value?.pause();
    musicEnabled.value = false;
    writeStorage(window.localStorage, enabledStorageKey, "false");
};

const toggleMusic = async () => {
    if (!audioElement.value) return;

    if (!audioElement.value.paused) {
        pauseMusic();
        return;
    }

    if (playbackError.value) audioElement.value.load();
    await playMusic(true);
};

const restoreProgress = () => {
    const player = audioElement.value;
    if (!player) return;

    const savedProgress = Number(
        readStorage(window.sessionStorage, progressStorageKey),
    );
    if (
        Number.isFinite(savedProgress) &&
        savedProgress > 0 &&
        savedProgress < player.duration - 1
    ) {
        player.currentTime = savedProgress;
    }

    if (musicEnabled.value) playMusic();
};

const rememberProgress = () => {
    const currentSecond = Math.floor(audioElement.value?.currentTime || 0);
    if (currentSecond === lastSavedSecond || currentSecond % 5 !== 0) return;

    lastSavedSecond = currentSecond;
    writeStorage(
        window.sessionStorage,
        progressStorageKey,
        String(currentSecond),
    );
};

onMounted(() => {
    if (audioElement.value) audioElement.value.volume = 0.3;
});

onBeforeUnmount(() => {
    rememberProgress();
    audioElement.value?.pause();
});
</script>

<template>
    <div class="mid-autumn-experience">
        <div class="codepro-trungthu" aria-hidden="true">
            <img
                v-for="decoration in decorations"
                :key="decoration.position"
                :class="`codepro-trungthu-${decoration.position}`"
                :src="decoration.src"
                alt=""
                decoding="async"
                draggable="false"
            />
        </div>

        <audio
            ref="audioElement"
            class="mid-autumn-audio"
            :src="musicUrl"
            preload="metadata"
            loop
            @play="isPlaying = true"
            @pause="isPlaying = false"
            @loadedmetadata="restoreProgress"
            @timeupdate="rememberProgress"
            @error="playbackError = true"
        />

        <button
            type="button"
            class="mid-autumn-music-button"
            :class="{
                playing: isPlaying,
                error: playbackError,
                'with-support': hasSupportWidget,
                'with-mobile-footer': hasMobileFooter,
            }"
            :aria-label="
                isPlaying ? 'Tắt nhạc Trung thu' : 'Bật nhạc Trung thu'
            "
            :aria-pressed="isPlaying"
            :title="
                playbackError
                    ? 'Thử tải lại nhạc Trung thu'
                    : isPlaying
                      ? 'Tắt nhạc Trung thu'
                      : 'Bật nhạc Trung thu'
            "
            @click="toggleMusic"
        >
            <SoundOutlined v-if="isPlaying" />
            <AudioMutedOutlined v-else />
        </button>
    </div>
</template>

<style scoped>
.mid-autumn-experience,
.codepro-trungthu {
    display: contents;
}

.codepro-trungthu {
    pointer-events: none;
}

.mid-autumn-audio {
    display: none;
}

.mid-autumn-music-button {
    position: fixed;
    right: 22px;
    bottom: 24px;
    z-index: 905;
    display: grid;
    width: 46px;
    height: 46px;
    padding: 0;
    place-items: center;
    border: 1px solid rgba(180, 35, 24, 0.2);
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.96);
    box-shadow: 0 8px 24px rgba(90, 28, 18, 0.2);
    color: #b42318;
    font-size: 20px;
    cursor: pointer;
    transition:
        transform 0.2s ease,
        background 0.2s ease,
        box-shadow 0.2s ease,
        color 0.2s ease;
}

.mid-autumn-music-button.with-support {
    bottom: 96px;
}

.mid-autumn-music-button.playing {
    border-color: #b42318;
    background: #b42318;
    color: #ffd76a;
}

.mid-autumn-music-button.error {
    border-color: #d92d20;
    color: #d92d20;
}

.mid-autumn-music-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 11px 28px rgba(90, 28, 18, 0.28);
}

.mid-autumn-music-button:focus-visible {
    outline: 3px solid rgba(250, 173, 20, 0.42);
    outline-offset: 3px;
}

.codepro-trungthu-left,
.codepro-trungthu-right,
.codepro-trungthu-bottom {
    position: fixed;
    z-index: 9999;
    display: block;
    height: auto;
    max-width: none;
    pointer-events: none;
    user-select: none;
}

.codepro-trungthu-left {
    top: 0;
    left: 0;
    width: 166px;
}

.codepro-trungthu-right {
    top: 0;
    right: 0;
    width: 166px;
}

.codepro-trungthu-bottom {
    bottom: -8px;
    left: 0;
    width: 333px;
}

@media (max-width: 1024px) {
    .codepro-trungthu-left,
    .codepro-trungthu-right,
    .codepro-trungthu-bottom {
        display: none !important;
    }
}

@media (max-width: 991px) {
    .mid-autumn-music-button {
        right: 18px;
        bottom: 24px;
    }

    .mid-autumn-music-button.with-mobile-footer {
        bottom: 104px;
    }

    .mid-autumn-music-button.with-support {
        bottom: 88px;
    }

    .mid-autumn-music-button.with-mobile-footer.with-support {
        bottom: 174px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .mid-autumn-music-button {
        transition: none;
    }
}
</style>
