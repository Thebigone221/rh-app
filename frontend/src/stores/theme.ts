import { ref, watch } from 'vue'

const THEME_KEY = 'smarthr-theme'
const COLOR_KEY = 'smarthr-primary-color'
const CUSTOM_COLOR_KEY = 'smarthr-custom-color'
const CUSTOM_ID = 'custom'

const isDark = ref(localStorage.getItem(THEME_KEY) === 'dark')
const customColor = ref(localStorage.getItem(CUSTOM_COLOR_KEY) || '#D62828')

function hexToRgb(hex: string) {
  const h = hex.replace('#', '')
  return {
    r: parseInt(h.substring(0, 2), 16),
    g: parseInt(h.substring(2, 4), 16),
    b: parseInt(h.substring(4, 6), 16),
  }
}

function rgbToHex(r: number, g: number, b: number) {
  const clamp = (n: number) => Math.max(0, Math.min(255, Math.round(n)))
  return '#' + [r, g, b].map(c => clamp(c).toString(16).padStart(2, '0')).join('')
}

function lighten(hex: string, factor: number) {
  const { r, g, b } = hexToRgb(hex)
  return rgbToHex(
    r + (255 - r) * factor,
    g + (255 - g) * factor,
    b + (255 - b) * factor,
  )
}

function darken(hex: string, factor: number) {
  const { r, g, b } = hexToRgb(hex)
  return rgbToHex(r * factor, g * factor, b * factor)
}

function luminance(hex: string) {
  const { r, g, b } = hexToRgb(hex)
  const rsr = r / 255, gsr = g / 255, bsr = b / 255
  const rl = rsr <= 0.03928 ? rsr / 12.92 : Math.pow((rsr + 0.055) / 1.055, 2.4)
  const gl = gsr <= 0.03928 ? gsr / 12.92 : Math.pow((gsr + 0.055) / 1.055, 2.4)
  const bl = bsr <= 0.03928 ? bsr / 12.92 : Math.pow((bsr + 0.055) / 1.055, 2.4)
  return 0.2126 * rl + 0.7152 * gl + 0.0722 * bl
}

function foregroundColor(hex: string) {
  return luminance(hex) > 0.5 ? '#000000' : '#ffffff'
}

function sidebarGradient(hex: string) {
  const { r, g, b } = hexToRgb(hex)
  const d1 = rgbToHex(Math.round(r * 0.06), Math.round(g * 0.06), Math.round(b * 0.06))
  const d2 = rgbToHex(Math.round(r * 0.09), Math.round(g * 0.09), Math.round(b * 0.09))
  const d3 = rgbToHex(Math.round(r * 0.04), Math.round(g * 0.04), Math.round(b * 0.04))
  return `linear-gradient(180deg, ${d1} 0%, ${d2} 50%, ${d3} 100%)`
}

function sidebarAccent(hex: string) {
  const { r, g, b } = hexToRgb(hex)
  return rgbToHex(Math.round(r * 0.15), Math.round(g * 0.15), Math.round(b * 0.15))
}

function sidebarBorder(hex: string) {
  const { r, g, b } = hexToRgb(hex)
  return rgbToHex(Math.round(r * 0.12), Math.round(g * 0.12), Math.round(b * 0.12))
}

function tintBg(hex: string) {
  const { r, g, b } = hexToRgb(hex)
  return rgbToHex(
    Math.round(r + (255 - r) * 0.9),
    Math.round(g + (255 - g) * 0.9),
    Math.round(b + (255 - b) * 0.9),
  )
}
function tintCardBg(hex: string) {
  const { r, g, b } = hexToRgb(hex)
  return rgbToHex(
    Math.round(r + (255 - r) * 0.94),
    Math.round(g + (255 - g) * 0.94),
    Math.round(b + (255 - b) * 0.94),
  )
}
function darkBg(hex: string) {
  const { r, g, b } = hexToRgb(hex)
  return rgbToHex(Math.round(r * 0.06), Math.round(g * 0.06), Math.round(b * 0.06))
}
function darkCardBg(hex: string) {
  const { r, g, b } = hexToRgb(hex)
  return rgbToHex(Math.round(r * 0.09), Math.round(g * 0.09), Math.round(b * 0.09))
}

function rgbValues(hex: string) {
  const { r, g, b } = hexToRgb(hex)
  return `${r}, ${g}, ${b}`
}

export function generatePresetFromColor(hex: string) {
  const primary = hex
  const primaryDark = darken(hex, 0.8)
  const primaryLight = lighten(hex, 0.35)
  const primarySurface = lighten(hex, 0.9)
  const primaryFg = foregroundColor(hex)
  const darkSurface = rgbToHex(
    Math.round(hexToRgb(hex).r * 0.1),
    Math.round(hexToRgb(hex).g * 0.1),
    Math.round(hexToRgb(hex).b * 0.1),
  )
  return {
    id: CUSTOM_ID,
    label: 'Personnalisée',
    colors: {
      '--primary': primary,
      '--primary-dark': primaryDark,
      '--primary-light': primaryLight,
      '--primary-surface': primarySurface,
      '--primary-foreground': primaryFg,
      '--primary-r': rgbValues(hex),
      '--sidebar-primary': primary,
      '--sidebar-background': sidebarGradient(hex),
      '--sidebar-accent': sidebarAccent(hex),
      '--sidebar-border': sidebarBorder(hex),
      '--gradient-primary': `linear-gradient(135deg, ${primary} 0%, ${primaryLight} 100%)`,
    },
    darkColors: {
      '--primary-surface': darkSurface,
      '--sidebar-background': sidebarGradient(hex),
      '--sidebar-accent': sidebarAccent(hex),
      '--sidebar-border': sidebarBorder(hex),
    },
  }
}

export interface ColorPreset {
  id: string
  label: string
  colors: Record<string, string>
  darkColors?: Record<string, string>
}

const SIDEBAR_LIGHT = {
  bg: 'linear-gradient(180deg, #07301f 0%, #092f21 50%, #06301e 100%)',
  accent: 'rgba(150, 116, 29, 0.12)',
  border: 'rgba(221, 217, 200, 0.16)',
}

const SIDEBAR_DARK = {
  bg: 'linear-gradient(180deg, #0a1510 0%, #0d1d16 50%, #08120d 100%)',
  accent: 'rgba(180, 138, 42, 0.14)',
  border: 'rgba(240, 246, 241, 0.12)',
}

const SIDEBAR_COLORS_RED = {
  '--sidebar-primary': '#96741d',
  '--sidebar-background': SIDEBAR_LIGHT.bg,
  '--sidebar-accent': SIDEBAR_LIGHT.accent,
  '--sidebar-border': SIDEBAR_LIGHT.border,
  '--primary-r': '11, 74, 54',
}
const SIDEBAR_DARK_RED = {
  '--sidebar-primary': '#b48a2a',
  '--sidebar-background': SIDEBAR_DARK.bg,
  '--sidebar-accent': SIDEBAR_DARK.accent,
  '--sidebar-border': SIDEBAR_DARK.border,
}

export const COLOR_PRESETS: ColorPreset[] = [
  {
    id: 'red',
    label: 'Vert registre',
    colors: {
      '--primary': '#0b4a36',
      '--primary-dark': '#07301f',
      '--primary-light': '#2c7a57',
      '--primary-surface': '#e8efe9',
      '--primary-foreground': '#ffffff',
      ...SIDEBAR_COLORS_RED,
      '--gradient-primary': 'linear-gradient(135deg, #0b4a36 0%, #2c7a57 100%)',
    },
    darkColors: { '--primary-surface': '#122720', ...SIDEBAR_DARK_RED },
  },
  {
    id: 'military-green',
    label: 'Vert militaire',
    colors: {
      '--primary': '#4a7c59',
      '--primary-dark': '#3a6348',
      '--primary-light': '#6b9e7a',
      '--primary-surface': '#f0f7f2',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#4a7c59'),
      '--sidebar-primary': '#4a7c59',
      '--sidebar-background': sidebarGradient('#4a7c59'),
      '--sidebar-accent': sidebarAccent('#4a7c59'),
      '--sidebar-border': sidebarBorder('#4a7c59'),
      '--gradient-primary': 'linear-gradient(135deg, #4a7c59 0%, #5c9e6e 100%)',
    },
    darkColors: { '--primary-surface': '#1a2d20', '--sidebar-background': sidebarGradient('#4a7c59'), '--sidebar-accent': sidebarAccent('#4a7c59'), '--sidebar-border': sidebarBorder('#4a7c59') },
  },
  {
    id: 'monochrome',
    label: 'Monochrome',
    colors: {
      '--primary': '#2c2c2c',
      '--primary-dark': '#1a1a1a',
      '--primary-light': '#555555',
      '--primary-surface': '#f0f0f0',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#2c2c2c'),
      '--sidebar-primary': '#2c2c2c',
      '--sidebar-background': sidebarGradient('#2c2c2c'),
      '--sidebar-accent': sidebarAccent('#2c2c2c'),
      '--sidebar-border': sidebarBorder('#2c2c2c'),
      '--gradient-primary': 'linear-gradient(135deg, #2c2c2c 0%, #444444 100%)',
    },
    darkColors: {
      '--primary': '#e0e0e0',
      '--primary-dark': '#cccccc',
      '--primary-light': '#f5f5f5',
      '--primary-surface': '#2a2a2a',
      '--primary-r': rgbValues('#e0e0e0'),
      '--sidebar-primary': '#e0e0e0',
      '--sidebar-background': sidebarGradient('#e0e0e0'),
      '--sidebar-accent': sidebarAccent('#e0e0e0'),
      '--sidebar-border': sidebarBorder('#e0e0e0'),
      '--gradient-primary': 'linear-gradient(135deg, #e0e0e0 0%, #f0f0f0 100%)',
    },
  },
  {
    id: 'black-white',
    label: 'Noir & Blanc',
    colors: {
      '--primary': '#000000',
      '--primary-dark': '#000000',
      '--primary-light': '#333333',
      '--primary-surface': '#f5f5f5',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#000000'),
      '--sidebar-primary': '#000000',
      '--sidebar-background': sidebarGradient('#000000'),
      '--sidebar-accent': sidebarAccent('#000000'),
      '--sidebar-border': sidebarBorder('#000000'),
      '--gradient-primary': 'linear-gradient(135deg, #000000 0%, #333333 100%)',
    },
    darkColors: {
      '--primary': '#ffffff',
      '--primary-dark': '#eeeeee',
      '--primary-light': '#ffffff',
      '--primary-surface': '#333333',
      '--primary-foreground': '#000000',
      '--primary-r': rgbValues('#ffffff'),
      '--sidebar-primary': '#ffffff',
      '--sidebar-background': sidebarGradient('#ffffff'),
      '--sidebar-accent': sidebarAccent('#ffffff'),
      '--sidebar-border': sidebarBorder('#ffffff'),
      '--gradient-primary': 'linear-gradient(135deg, #ffffff 0%, #dddddd 100%)',
    },
  },
  {
    id: 'pink',
    label: 'Rose',
    colors: {
      '--primary': '#d63384',
      '--primary-dark': '#b82e72',
      '--primary-light': '#e668a3',
      '--primary-surface': '#fef0f7',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#d63384'),
      '--sidebar-primary': '#d63384',
      '--sidebar-background': sidebarGradient('#d63384'),
      '--sidebar-accent': sidebarAccent('#d63384'),
      '--sidebar-border': sidebarBorder('#d63384'),
      '--gradient-primary': 'linear-gradient(135deg, #d63384 0%, #e668a3 100%)',
    },
    darkColors: { '--primary-surface': '#2d1a24', '--sidebar-background': sidebarGradient('#d63384'), '--sidebar-accent': sidebarAccent('#d63384'), '--sidebar-border': sidebarBorder('#d63384') },
  },
  {
    id: 'blue',
    label: 'Bleu',
    colors: {
      '--primary': '#2563eb',
      '--primary-dark': '#1d4ed8',
      '--primary-light': '#60a5fa',
      '--primary-surface': '#eff6ff',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#2563eb'),
      '--sidebar-primary': '#2563eb',
      '--sidebar-background': sidebarGradient('#2563eb'),
      '--sidebar-accent': sidebarAccent('#2563eb'),
      '--sidebar-border': sidebarBorder('#2563eb'),
      '--gradient-primary': 'linear-gradient(135deg, #2563eb 0%, #60a5fa 100%)',
    },
    darkColors: { '--primary-surface': '#0a1a3a', '--sidebar-background': sidebarGradient('#2563eb'), '--sidebar-accent': sidebarAccent('#2563eb'), '--sidebar-border': sidebarBorder('#2563eb') },
  },
  {
    id: 'orange',
    label: 'Orange',
    colors: {
      '--primary': '#f59e0b',
      '--primary-dark': '#d97706',
      '--primary-light': '#fbbf24',
      '--primary-surface': '#fffbeb',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#f59e0b'),
      '--sidebar-primary': '#f59e0b',
      '--sidebar-background': sidebarGradient('#f59e0b'),
      '--sidebar-accent': sidebarAccent('#f59e0b'),
      '--sidebar-border': sidebarBorder('#f59e0b'),
      '--gradient-primary': 'linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%)',
    },
    darkColors: { '--primary-surface': '#2d1f0a', '--sidebar-background': sidebarGradient('#f59e0b'), '--sidebar-accent': sidebarAccent('#f59e0b'), '--sidebar-border': sidebarBorder('#f59e0b') },
  },
  {
    id: 'purple',
    label: 'Violet',
    colors: {
      '--primary': '#7c3aed',
      '--primary-dark': '#6d28d9',
      '--primary-light': '#a78bfa',
      '--primary-surface': '#f5f3ff',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#7c3aed'),
      '--sidebar-primary': '#7c3aed',
      '--sidebar-background': sidebarGradient('#7c3aed'),
      '--sidebar-accent': sidebarAccent('#7c3aed'),
      '--sidebar-border': sidebarBorder('#7c3aed'),
      '--gradient-primary': 'linear-gradient(135deg, #7c3aed 0%, #a78bfa 100%)',
    },
    darkColors: { '--primary-surface': '#1f0a3a', '--sidebar-background': sidebarGradient('#7c3aed'), '--sidebar-accent': sidebarAccent('#7c3aed'), '--sidebar-border': sidebarBorder('#7c3aed') },
  },
  {
    id: 'teal',
    label: 'Sarcelle',
    colors: {
      '--primary': '#0d9488',
      '--primary-dark': '#0f766e',
      '--primary-light': '#2dd4bf',
      '--primary-surface': '#f0fdfa',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#0d9488'),
      '--sidebar-primary': '#0d9488',
      '--sidebar-background': sidebarGradient('#0d9488'),
      '--sidebar-accent': sidebarAccent('#0d9488'),
      '--sidebar-border': sidebarBorder('#0d9488'),
      '--gradient-primary': 'linear-gradient(135deg, #0d9488 0%, #2dd4bf 100%)',
    },
    darkColors: { '--primary-surface': '#0a1f1d', '--sidebar-background': sidebarGradient('#0d9488'), '--sidebar-accent': sidebarAccent('#0d9488'), '--sidebar-border': sidebarBorder('#0d9488') },
  },
  {
    id: 'indigo',
    label: 'Indigo',
    colors: {
      '--primary': '#4f46e5',
      '--primary-dark': '#4338ca',
      '--primary-light': '#818cf8',
      '--primary-surface': '#eef2ff',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#4f46e5'),
      '--sidebar-primary': '#4f46e5',
      '--sidebar-background': sidebarGradient('#4f46e5'),
      '--sidebar-accent': sidebarAccent('#4f46e5'),
      '--sidebar-border': sidebarBorder('#4f46e5'),
      '--gradient-primary': 'linear-gradient(135deg, #4f46e5 0%, #818cf8 100%)',
    },
    darkColors: { '--primary-surface': '#14103a', '--sidebar-background': sidebarGradient('#4f46e5'), '--sidebar-accent': sidebarAccent('#4f46e5'), '--sidebar-border': sidebarBorder('#4f46e5') },
  },
  {
    id: 'brown',
    label: 'Brun',
    colors: {
      '--primary': '#8B5E3C',
      '--primary-dark': '#6d4930',
      '--primary-light': '#a67c5b',
      '--primary-surface': '#f9f5f0',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#8B5E3C'),
      '--sidebar-primary': '#8B5E3C',
      '--sidebar-background': sidebarGradient('#8B5E3C'),
      '--sidebar-accent': sidebarAccent('#8B5E3C'),
      '--sidebar-border': sidebarBorder('#8B5E3C'),
      '--gradient-primary': 'linear-gradient(135deg, #8B5E3C 0%, #a67c5b 100%)',
    },
    darkColors: { '--primary-surface': '#1f150e', '--sidebar-background': sidebarGradient('#8B5E3C'), '--sidebar-accent': sidebarAccent('#8B5E3C'), '--sidebar-border': sidebarBorder('#8B5E3C') },
  },
  {
    id: 'yellow',
    label: 'Jaune',
    colors: {
      '--primary': '#ca8a04',
      '--primary-dark': '#a16207',
      '--primary-light': '#eab308',
      '--primary-surface': '#fefce8',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#ca8a04'),
      '--sidebar-primary': '#ca8a04',
      '--sidebar-background': sidebarGradient('#ca8a04'),
      '--sidebar-accent': sidebarAccent('#ca8a04'),
      '--sidebar-border': sidebarBorder('#ca8a04'),
      '--gradient-primary': 'linear-gradient(135deg, #ca8a04 0%, #eab308 100%)',
    },
    darkColors: { '--primary-surface': '#2d1f0a', '--sidebar-background': sidebarGradient('#ca8a04'), '--sidebar-accent': sidebarAccent('#ca8a04'), '--sidebar-border': sidebarBorder('#ca8a04') },
  },
  {
    id: 'lime',
    label: 'Citron vert',
    colors: {
      '--primary': '#65a30d',
      '--primary-dark': '#4d7c0f',
      '--primary-light': '#84cc16',
      '--primary-surface': '#f7fee7',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#65a30d'),
      '--sidebar-primary': '#65a30d',
      '--sidebar-background': sidebarGradient('#65a30d'),
      '--sidebar-accent': sidebarAccent('#65a30d'),
      '--sidebar-border': sidebarBorder('#65a30d'),
      '--gradient-primary': 'linear-gradient(135deg, #65a30d 0%, #84cc16 100%)',
    },
    darkColors: { '--primary-surface': '#1a2d0a', '--sidebar-background': sidebarGradient('#65a30d'), '--sidebar-accent': sidebarAccent('#65a30d'), '--sidebar-border': sidebarBorder('#65a30d') },
  },
  {
    id: 'cyan',
    label: 'Cyan',
    colors: {
      '--primary': '#0891b2',
      '--primary-dark': '#0e7490',
      '--primary-light': '#22d3ee',
      '--primary-surface': '#ecfeff',
      '--primary-foreground': '#ffffff',
      '--primary-r': rgbValues('#0891b2'),
      '--sidebar-primary': '#0891b2',
      '--sidebar-background': sidebarGradient('#0891b2'),
      '--sidebar-accent': sidebarAccent('#0891b2'),
      '--sidebar-border': sidebarBorder('#0891b2'),
      '--gradient-primary': 'linear-gradient(135deg, #0891b2 0%, #22d3ee 100%)',
    },
    darkColors: { '--primary-surface': '#0a1f2d', '--sidebar-background': sidebarGradient('#0891b2'), '--sidebar-accent': sidebarAccent('#0891b2'), '--sidebar-border': sidebarBorder('#0891b2') },
  },
]

function getInitialPreset(): ColorPreset {
  const saved = localStorage.getItem(COLOR_KEY)
  if (saved === CUSTOM_ID) {
    return generatePresetFromColor(customColor.value)
  }
  return COLOR_PRESETS.find(p => p.id === saved) ?? COLOR_PRESETS[0]!
}

const activePreset = ref<ColorPreset>(getInitialPreset())

function applyTheme(isDarkValue: boolean) {
  document.documentElement.classList.toggle('dark', isDarkValue)
}

function buildPresetCss(preset: ColorPreset): string {
  const primary = preset.colors['--primary']
  const bg = primary ? tintBg(primary) : '#FFF8F0'
  const bgCard = primary ? tintCardBg(primary) : '#ffffff'
  const bgWarm = `linear-gradient(180deg, ${bgCard} 0%, ${bg} 100%)`
  const rootVars = Object.entries(preset.colors).map(([k, v]) => `  ${k}: ${v};`).join('\n')
  let css = `:root {\n  --background: ${bg};\n  --background-card: ${bgCard};\n  --background-warm: ${bgWarm};\n${rootVars}\n}\n`
  if (preset.darkColors) {
    const darkPrimary = preset.darkColors['--primary'] || primary
    const dBg = darkPrimary ? darkBg(darkPrimary) : '#0f1219'
    const dBgCard = darkPrimary ? darkCardBg(darkPrimary) : '#1a1e28'
    const dBgWarm = `linear-gradient(180deg, ${dBgCard} 0%, ${dBg} 100%)`
    const darkVars = Object.entries(preset.darkColors).map(([k, v]) => `  ${k}: ${v};`).join('\n')
    css += `.dark {\n  --background: ${dBg};\n  --background-card: ${dBgCard};\n  --background-warm: ${dBgWarm};\n${darkVars}\n}\n`
  }
  return css
}

function applyPreset(presetId: string) {
  if (presetId === CUSTOM_ID) {
    applyCustomColor(customColor.value)
    return
  }
  const preset = COLOR_PRESETS.find(p => p.id === presetId)
  if (!preset) return
  let styleEl = document.getElementById('primary-preset') as HTMLStyleElement
  if (!styleEl) {
    styleEl = document.createElement('style')
    styleEl.id = 'primary-preset'
    document.head.appendChild(styleEl)
  }
  styleEl.textContent = buildPresetCss(preset)
  activePreset.value = preset
  localStorage.setItem(COLOR_KEY, presetId)
}

function applyCustomColor(hex: string) {
  const preset = generatePresetFromColor(hex)
  let styleEl = document.getElementById('primary-preset') as HTMLStyleElement
  if (!styleEl) {
    styleEl = document.createElement('style')
    styleEl.id = 'primary-preset'
    document.head.appendChild(styleEl)
  }
  styleEl.textContent = buildPresetCss(preset)
  activePreset.value = preset
  customColor.value = hex
  localStorage.setItem(COLOR_KEY, CUSTOM_ID)
  localStorage.setItem(CUSTOM_COLOR_KEY, hex)
}

function initPreset() {
  const saved = localStorage.getItem(COLOR_KEY)
  if (saved) {
    applyPreset(saved)
  } else {
    applyPreset('red')
    localStorage.removeItem(CUSTOM_COLOR_KEY)
  }
}

initPreset()
applyTheme(isDark.value)

watch(isDark, (val) => {
  localStorage.setItem(THEME_KEY, val ? 'dark' : 'light')
  applyTheme(val)
})

export function useTheme() {
  function toggle() {
    isDark.value = !isDark.value
  }

  function setTheme(dark: boolean) {
    isDark.value = dark
  }

  function setPrimaryColor(presetId: string) {
    applyPreset(presetId)
  }

  function setCustomColor(hex: string) {
    applyCustomColor(hex)
  }

  return {
    isDark,
    toggle,
    setTheme,
    activePreset,
    setPrimaryColor,
    setCustomColor,
    customColor,
    COLOR_PRESETS,
    CUSTOM_ID,
    generatePresetFromColor,
  }
}
