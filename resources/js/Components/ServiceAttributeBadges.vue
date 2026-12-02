<script setup>
import { computed } from 'vue';

const props = defineProps({
    attributes: { type: [Array, String, Object], default: () => [] },
});

const COLOR_MAP = {
    purple: {
        color: '#c026d3',
        border: '#d946ef',
        bg: '#fae8ff',
    },
    success: {
        color: '#059669',
        border: '#10b981',
        bg: '#ecfdf5',
    },
    green: {
        color: '#059669',
        border: '#10b981',
        bg: '#ecfdf5',
    },
    warning: {
        color: '#d97706',
        border: '#f59e0b',
        bg: '#fef3c7',
    },
    orange: {
        color: '#ea580c',
        border: '#f97316',
        bg: '#ffedd5',
    },
    amber: {
        color: '#d97706',
        border: '#f59e0b',
        bg: '#fef3c7',
    },
    primary: {
        color: '#2563eb',
        border: '#3b82f6',
        bg: '#eff6ff',
    },
    blue: {
        color: '#2563eb',
        border: '#3b82f6',
        bg: '#eff6ff',
    },
    danger: {
        color: '#dc2626',
        border: '#ef4444',
        bg: '#fee2e2',
    },
    red: {
        color: '#dc2626',
        border: '#ef4444',
        bg: '#fee2e2',
    },
    pink: {
        color: '#db2777',
        border: '#ec4899',
        bg: '#fce7f3',
    },
    cyan: {
        color: '#0891b2',
        border: '#06b6d4',
        bg: '#cffafe',
    },
    secondary: {
        color: '#475569',
        border: '#94a3b8',
        bg: '#f1f5f9',
    },
    gray: {
        color: '#475569',
        border: '#94a3b8',
        bg: '#f1f5f9',
    },
};

const tags = computed(() => {
    let value = props.attributes;
    if (typeof value === 'string') {
        try { value = JSON.parse(value); } catch { value = []; }
    }
    if (value && !Array.isArray(value) && typeof value === 'object') value = Object.values(value);
    return (Array.isArray(value) ? value : []).filter((tag) => String(tag?.name || '').trim());
});

const hexToRgba = (hex, alpha = 0.12) => {
    hex = String(hex || '').replace('#', '').trim();
    if (hex.length === 3) {
        hex = hex.split('').map(c => c + c).join('');
    }
    if (!/^[0-9a-f]{6}$/i.test(hex)) {
        return null;
    }
    const r = parseInt(hex.substring(0, 2), 16);
    const g = parseInt(hex.substring(2, 4), 16);
    const b = parseInt(hex.substring(4, 6), 16);
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
};

const getBadgeStyle = (tag) => {
    const isSolid = String(tag?.style_type ?? tag?.styleType ?? 'outline') === 'solid';
    const customColor = String(tag?.custom_color ?? tag?.customColor ?? '').trim();
    const styleKey = String(tag?.style || 'primary').toLowerCase();

    // Priority 1: Custom Color ONLY if style is 'custom'
    if (styleKey === 'custom' && /^#[0-9a-f]{3,8}$/i.test(customColor)) {
        if (isSolid) {
            return {
                backgroundColor: customColor,
                borderColor: customColor,
                color: '#ffffff',
            };
        }
        return {
            backgroundColor: hexToRgba(customColor, 0.12) || '#f8fafc',
            borderColor: customColor,
            color: customColor,
        };
    }

    // Priority 2: Predefined style palette
    const palette = COLOR_MAP[styleKey] || COLOR_MAP.primary;
    if (isSolid) {
        return {
            backgroundColor: palette.border,
            borderColor: palette.border,
            color: '#ffffff',
        };
    }
    return {
        backgroundColor: palette.bg,
        borderColor: palette.border,
        color: palette.color,
    };
};

const iconValue = (tag) => String(tag?.icon || '').trim();
const isImageIcon = (tag) => String(tag?.icon_type ?? tag?.iconType ?? '') === 'image' || /^(https?:)?\/\//i.test(iconValue(tag)) || /^(\/|data:image\/)/i.test(iconValue(tag));
const isEmoji = (str) => {
    if (!str) return false;
    return /\p{Extended_Pictographic}/u.test(str);
};

const getFontAwesomeClass = (str) => {
    str = String(str || '').trim();
    if (!str) return '';

    // If user pasted HTML snippet: <i class="fad fa-fire me-1"></i>
    const tagMatch = str.match(/class=["']([^"']+)["']/i);
    if (tagMatch) {
        str = tagMatch[1];
    }

    const tokens = str.split(/\s+/).filter(Boolean);
    const classes = [];
    let hasFamily = false;
    let iconName = '';

    for (let token of tokens) {
        // Strip utility classes like me-1, ms-1, mr-1, text-danger, etc.
        if (/^(me|ms|mr|ml|p|m|text)-[a-z0-9]+$/i.test(token)) continue;

        // Family prefixes
        if (/^(fa-solid|fas)$/i.test(token)) {
            classes.push('fa-solid');
            hasFamily = true;
        } else if (/^(fa-regular|far)$/i.test(token)) {
            classes.push('fa-regular');
            hasFamily = true;
        } else if (/^(fa-brands|fab)$/i.test(token)) {
            classes.push('fa-brands');
            hasFamily = true;
        } else if (/^(fad|fa-duotone|fal|fa-light|fat|fa-thin)$/i.test(token)) {
            // Map pro/duotone to fa-solid for universal free font compatibility
            classes.push('fa-solid');
            hasFamily = true;
        } else if (/^fa$/i.test(token)) {
            classes.push('fa-solid');
            hasFamily = true;
        } else if (/^fa-[\w-]+$/i.test(token)) {
            iconName = token.toLowerCase();
        } else if (/^[a-z0-9-]+$/i.test(token) && !token.includes(':')) {
            iconName = `fa-${token.toLowerCase()}`;
        } else {
            classes.push(token);
        }
    }

    if (iconName) {
        classes.push(iconName);
    }

    if (!hasFamily) {
        classes.unshift('fa-solid');
    }

    return [...new Set(classes)].join(' ');
};

const isFontAwesome = (str) => {
    if (!str) return false;
    str = String(str).trim();
    if (/<i[^>]*class=["'][^"']*fa/i.test(str)) return true;
    if (/^(fa[srlbtd]?|fa-(solid|regular|brands|light|thin|duotone))\s+/i.test(str)) return true;
    if (/^fa-[\w-]+$/i.test(str)) return true;
    if (/^[a-z0-9-]+$/i.test(str) && !str.includes(':')) return true;
    return false;
};
</script>

<template>
    <span v-if='tags.length' class='service-attribute-list'>
        <span 
            v-for='(tag, index) in tags' 
            :key='index' 
            class='service-attribute' 
            :style='getBadgeStyle(tag)' 
            :title='tag.name'
        >
            <img v-if='iconValue(tag) && isImageIcon(tag)' :src='iconValue(tag)' alt='' class='service-attribute__icon' />
            <span v-else-if='iconValue(tag) && isEmoji(iconValue(tag))' class='service-attribute__emoji'>{{ iconValue(tag) }}</span>
            <i v-else-if='iconValue(tag) && isFontAwesome(iconValue(tag))' :class='getFontAwesomeClass(iconValue(tag))' class='service-attribute__icon service-attribute__fa' aria-hidden='true'></i>
            <iconify-icon v-else-if='iconValue(tag)' :icon='iconValue(tag)' class='service-attribute__icon' aria-hidden='true' />
            <span class="service-attribute__name">{{ tag.name }}</span>
        </span>
    </span>
</template>

<style scoped>
.service-attribute-list {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 5px;
    min-width: 0;
    margin-left: 6px;
    vertical-align: middle;
}
.service-attribute {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    min-height: 20px;
    padding: 2px 8px;
    border: 1.5px solid transparent;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    line-height: 1.25;
    white-space: nowrap;
    box-sizing: border-box;
    transition: all 0.2s ease;
}
.service-attribute__icon {
    width: 14px;
    height: 14px;
    flex: 0 0 14px;
    object-fit: contain;
    font-size: 12px;
    color: inherit;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.service-attribute__fa {
    font-size: 12px !important;
    line-height: 1 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    color: inherit !important;
}
.service-attribute__emoji {
    font-size: 12px;
    line-height: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.service-attribute__name {
    display: inline-block;
    color: inherit;
}
@media (max-width: 600px) {
    .service-attribute-list {
        margin-left: 0;
    }
}
</style>
