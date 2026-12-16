/**
 * Custom Sticker Assets (SVG Data URI based)
 * Menggantikan emoji bawaan OS agar 100% konsisten di semua platform/perangkat.
 * Gaya referensi Pinterest: ekspresi wajah lucu, kucing/hewan imut, komik & aksen pop-art.
 * Dikelompokkan tepat ke dalam 3 Kategori Utama.
 */

// Helper membuat SVG data URL
const svgToUri = (svg) => `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`

export const STICKER_CATEGORIES = [
  {
    id: 'expressions',
    name: 'Ekspresi & Wajah',
    icon: 'sentiment_very_satisfied',
    stickers: [
      {
        id: 'exp_blush_sparkle',
        name: 'Blush Sparkle',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <ellipse cx="26" cy="50" rx="14" ry="9" fill="#ff7698" opacity="0.8"/>
          <ellipse cx="74" cy="50" rx="14" ry="9" fill="#ff7698" opacity="0.8"/>
          <path d="M20 38 Q26 30 32 38" stroke="#2a2545" stroke-width="4" fill="none" stroke-linecap="round"/>
          <path d="M68 38 Q74 30 80 38" stroke="#2a2545" stroke-width="4" fill="none" stroke-linecap="round"/>
          <path d="M42 60 Q50 68 58 60" stroke="#2a2545" stroke-width="4" fill="none" stroke-linecap="round"/>
          <path d="M50 14 L53 24 L63 27 L53 30 L50 40 L47 30 L37 27 L47 24 Z" fill="#ffd15c"/>
        </svg>`)
      },
      {
        id: 'exp_cute_eyes',
        name: 'Anime Sparkle Eyes',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <circle cx="30" cy="50" r="18" fill="#1b1736"/>
          <circle cx="70" cy="50" r="18" fill="#1b1736"/>
          <circle cx="26" cy="44" r="7" fill="#ffffff"/>
          <circle cx="35" cy="56" r="3.5" fill="#ffffff"/>
          <circle cx="66" cy="44" r="7" fill="#ffffff"/>
          <circle cx="75" cy="56" r="3.5" fill="#ffffff"/>
          <path d="M44 64 Q50 72 56 64" stroke="#ff4d79" stroke-width="4" fill="none" stroke-linecap="round"/>
        </svg>`)
      },
      {
        id: 'exp_surprised_sweat',
        name: 'Sweat Drop Sigh',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <path d="M25 45 Q35 48 40 45" stroke="#2a2545" stroke-width="4" fill="none" stroke-linecap="round"/>
          <path d="M60 45 Q65 48 75 45" stroke="#2a2545" stroke-width="4" fill="none" stroke-linecap="round"/>
          <ellipse cx="50" cy="62" rx="7" ry="10" fill="#2a2545"/>
          <!-- Sweat drop -->
          <path d="M78 20 C78 20 86 32 86 38 C86 43 82 46 78 46 C74 46 70 43 70 38 C70 32 78 20 78 20 Z" fill="#60a5fa" stroke="#2563eb" stroke-width="2"/>
        </svg>`)
      },
      {
        id: 'exp_heart_eyes',
        name: 'Pink Heart Eyes',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <path d="M30 42 C20 30 10 44 26 58 L30 62 L34 58 C50 44 40 30 30 42 Z" fill="#ff3366"/>
          <path d="M70 42 C60 30 50 44 66 58 L70 62 L74 58 C90 44 80 30 70 42 Z" fill="#ff3366"/>
          <path d="M43 68 Q50 78 57 68" stroke="#ff3366" stroke-width="4" fill="#ffb3c6" stroke-linecap="round"/>
        </svg>`)
      },
      {
        id: 'exp_wink_star',
        name: 'Wink Star',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <path d="M20 50 Q30 40 40 50" stroke="#1b1736" stroke-width="5" fill="none" stroke-linecap="round"/>
          <path d="M70 35 L73 45 L83 48 L73 51 L70 61 L67 51 L57 48 L67 45 Z" fill="#ffd15c" stroke="#1b1736" stroke-width="2"/>
          <path d="M40 68 Q50 80 60 68" stroke="#1b1736" stroke-width="4" fill="#ff5376" stroke-linecap="round"/>
        </svg>`)
      },
      {
        id: 'exp_crying_stream',
        name: 'Dramatic Comic Cry',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <path d="M22 46 L38 46" stroke="#1b1736" stroke-width="5" stroke-linecap="round"/>
          <path d="M62 46 L78 46" stroke="#1b1736" stroke-width="5" stroke-linecap="round"/>
          <path d="M28 50 C28 50 24 75 24 88 C24 94 34 94 34 88 C34 75 30 50 30 50 Z" fill="#38bdf8" opacity="0.9"/>
          <path d="M68 50 C68 50 64 75 64 88 C64 94 74 94 74 88 C74 75 70 50 70 50 Z" fill="#38bdf8" opacity="0.9"/>
          <path d="M42 66 Q50 58 58 66" stroke="#1b1736" stroke-width="4" fill="none" stroke-linecap="round"/>
        </svg>`)
      },
      {
        id: 'exp_cute_cat_mouth',
        name: 'Cat Smile :3',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <circle cx="32" cy="42" r="5" fill="#2a2545"/>
          <circle cx="68" cy="42" r="5" fill="#2a2545"/>
          <ellipse cx="24" cy="50" rx="9" ry="5" fill="#ff9ebb" opacity="0.8"/>
          <ellipse cx="76" cy="50" rx="9" ry="5" fill="#ff9ebb" opacity="0.8"/>
          <path d="M38 56 Q44 64 50 58 Q56 64 62 56" stroke="#2a2545" stroke-width="4" fill="none" stroke-linecap="round"/>
        </svg>`)
      },
      {
        id: 'exp_dizzy_spiral',
        name: 'Dizzy Spirals',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <path d="M30 50 A6 6 0 0 1 24 44 A10 10 0 0 1 34 34 A14 14 0 0 1 44 48" stroke="#6366f1" stroke-width="3.5" fill="none"/>
          <path d="M70 50 A6 6 0 0 1 64 44 A10 10 0 0 1 74 34 A14 14 0 0 1 84 48" stroke="#6366f1" stroke-width="3.5" fill="none"/>
          <path d="M40 68 Q50 62 60 68" stroke="#2a2545" stroke-width="4" fill="none" stroke-linecap="round"/>
        </svg>`)
      }
    ]
  },
  {
    id: 'characters',
    name: 'Karakter & Hewan Lucu',
    icon: 'cruelty_free',
    stickers: [
      {
        id: 'char_white_cat',
        name: 'White Peeking Kitty',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <path d="M20 75 L20 48 L32 25 L45 42 L55 42 L68 25 L80 48 L80 75 Z" fill="#ffffff" stroke="#1e1b4b" stroke-width="4" stroke-linejoin="round"/>
          <polygon points="26,45 33,32 40,44" fill="#fda4af"/>
          <polygon points="60,44 67,32 74,45" fill="#fda4af"/>
          <ellipse cx="38" cy="56" rx="4" ry="6" fill="#1e1b4b"/>
          <ellipse cx="62" cy="56" rx="4" ry="6" fill="#1e1b4b"/>
          <circle cx="40" cy="54" r="1.5" fill="#ffffff"/>
          <circle cx="64" cy="54" r="1.5" fill="#ffffff"/>
          <ellipse cx="28" cy="62" rx="6" ry="3.5" fill="#f472b6" opacity="0.8"/>
          <ellipse cx="72" cy="62" rx="6" ry="3.5" fill="#f472b6" opacity="0.8"/>
          <path d="M46 64 Q50 68 54 64" stroke="#1e1b4b" stroke-width="3" fill="none" stroke-linecap="round"/>
        </svg>`)
      },
      {
        id: 'char_black_cat',
        name: 'Black Cat Silhouette',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <circle cx="50" cy="55" r="30" fill="#18181b"/>
          <polygon points="24,42 30,16 44,32" fill="#18181b"/>
          <polygon points="56,32 70,16 76,42" fill="#18181b"/>
          <!-- Big Yellow Eyes -->
          <ellipse cx="38" cy="52" rx="7" ry="11" fill="#fde047"/>
          <ellipse cx="62" cy="52" rx="7" ry="11" fill="#fde047"/>
          <ellipse cx="39" cy="52" rx="2.5" ry="9" fill="#18181b"/>
          <ellipse cx="61" cy="52" rx="2.5" ry="9" fill="#18181b"/>
          <polygon points="48,64 52,64 50,67" fill="#f472b6"/>
        </svg>`)
      },
      {
        id: 'char_shiba_dog',
        name: 'Happy Shiba Inu',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <circle cx="50" cy="52" r="32" fill="#f59e0b" stroke="#78350f" stroke-width="3.5"/>
          <polygon points="20,35 24,14 42,26" fill="#d97706" stroke="#78350f" stroke-width="3.5"/>
          <polygon points="58,26 76,14 80,35" fill="#d97706" stroke="#78350f" stroke-width="3.5"/>
          <path d="M26 55 Q50 78 74 55 Q50 42 26 55 Z" fill="#fef3c7"/>
          <circle cx="36" cy="46" r="4" fill="#78350f"/>
          <circle cx="64" cy="46" r="4" fill="#78350f"/>
          <ellipse cx="50" cy="54" rx="5" ry="4" fill="#78350f"/>
          <path d="M46 62 Q50 67 54 62" stroke="#78350f" stroke-width="3" fill="none" stroke-linecap="round"/>
        </svg>`)
      },
      {
        id: 'char_bunny_headband',
        name: 'Fluffy Bunny',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <!-- Bunny ears -->
          <ellipse cx="34" cy="28" rx="8" ry="22" fill="#ffffff" stroke="#2a2545" stroke-width="3.5"/>
          <ellipse cx="34" cy="28" rx="4" ry="15" fill="#fda4af"/>
          <ellipse cx="66" cy="28" rx="8" ry="22" fill="#ffffff" stroke="#2a2545" stroke-width="3.5"/>
          <ellipse cx="66" cy="28" rx="4" ry="15" fill="#fda4af"/>
          <circle cx="50" cy="62" r="28" fill="#ffffff" stroke="#2a2545" stroke-width="3.5"/>
          <ellipse cx="38" cy="60" rx="3.5" ry="5" fill="#2a2545"/>
          <ellipse cx="62" cy="60" rx="3.5" ry="5" fill="#2a2545"/>
          <polygon points="48,67 52,67 50,70" fill="#f43f5e"/>
          <ellipse cx="28" cy="66" rx="6" ry="3.5" fill="#fda4af"/>
          <ellipse cx="72" cy="66" rx="6" ry="3.5" fill="#fda4af"/>
        </svg>`)
      },
      {
        id: 'char_bear_paws',
        name: 'Cute Brown Bear',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <circle cx="26" cy="28" r="12" fill="#92400e" stroke="#451a03" stroke-width="3"/>
          <circle cx="26" cy="28" r="6" fill="#fcd34d"/>
          <circle cx="74" cy="28" r="12" fill="#92400e" stroke="#451a03" stroke-width="3"/>
          <circle cx="74" cy="28" r="6" fill="#fcd34d"/>
          <circle cx="50" cy="56" r="32" fill="#b45309" stroke="#451a03" stroke-width="3.5"/>
          <ellipse cx="50" cy="64" rx="14" ry="10" fill="#fde68a"/>
          <circle cx="36" cy="50" r="4" fill="#451a03"/>
          <circle cx="64" cy="50" r="4" fill="#451a03"/>
          <ellipse cx="50" cy="62" rx="5" ry="4" fill="#451a03"/>
        </svg>`)
      },
      {
        id: 'char_ghost_boo',
        name: 'Little Spooky Ghost',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <path d="M22 80 C22 35 30 18 50 18 C70 18 78 35 78 80 Q68 70 60 80 Q50 70 42 80 Q32 70 22 80 Z" fill="#f8fafc" stroke="#334155" stroke-width="3.5" stroke-linejoin="round"/>
          <circle cx="40" cy="45" r="4.5" fill="#1e293b"/>
          <circle cx="60" cy="45" r="4.5" fill="#1e293b"/>
          <ellipse cx="50" cy="56" rx="6" ry="8" fill="#1e293b"/>
          <ellipse cx="32" cy="53" rx="5" ry="3" fill="#f472b6" opacity="0.7"/>
          <ellipse cx="68" cy="53" rx="5" ry="3" fill="#f472b6" opacity="0.7"/>
        </svg>`)
      }
    ]
  },
  {
    id: 'comic_accents',
    name: 'Komik, Bubble & Aksen',
    icon: 'chat_bubble',
    stickers: [
      {
        id: 'acc_speech_bubble_love',
        name: 'Love Speech Bubble',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <path d="M15 22 Q15 15 25 15 L75 15 Q85 15 85 25 L85 60 Q85 70 75 70 L40 70 L24 84 L26 70 L25 70 Q15 70 15 60 Z" fill="#ffffff" stroke="#1e1b4b" stroke-width="4.5" stroke-linejoin="round"/>
          <path d="M50 36 C44 26 34 38 48 50 L50 52 L52 50 C66 38 56 26 50 36 Z" fill="#ff3366"/>
        </svg>`)
      },
      {
        id: 'acc_comic_boom',
        name: 'Y2K Sparkle Burst',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <polygon points="50,5 62,35 95,28 72,50 95,72 62,65 50,95 38,65 5,72 28,50 5,28 38,35" fill="#facc15" stroke="#1e1b4b" stroke-width="4" stroke-linejoin="round"/>
          <polygon points="50,20 58,40 80,35 65,50 80,65 58,60 50,80 42,60 20,65 35,50 20,35 42,40" fill="#f43f5e"/>
        </svg>`)
      },
      {
        id: 'acc_heart_badge',
        name: 'Chunky Chrome Heart',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <path d="M50 26 C36 8 12 28 34 56 L50 72 L66 56 C88 28 64 8 50 26 Z" fill="#ec4899" stroke="#1e1b4b" stroke-width="4.5" stroke-linejoin="round"/>
          <path d="M34 26 Q40 18 46 24" stroke="#ffffff" stroke-width="3.5" fill="none" stroke-linecap="round"/>
        </svg>`)
      },
      {
        id: 'acc_kawaii_star',
        name: 'Kawaii Star Badge',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <polygon points="50,10 62,38 92,40 68,60 76,90 50,72 24,90 32,60 8,40 38,38" fill="#ffd15c" stroke="#1e1b4b" stroke-width="4" stroke-linejoin="round"/>
          <circle cx="43" cy="48" r="3" fill="#1e1b4b"/>
          <circle cx="57" cy="48" r="3" fill="#1e1b4b"/>
          <ellipse cx="36" cy="52" rx="4" ry="2" fill="#ff7698"/>
          <ellipse cx="64" cy="52" rx="4" ry="2" fill="#ff7698"/>
          <path d="M47 55 Q50 58 53 55" stroke="#1e1b4b" stroke-width="2.5" fill="none" stroke-linecap="round"/>
        </svg>`)
      },
      {
        id: 'acc_ribbon_bow',
        name: 'Pastel Coquette Bow',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <ellipse cx="50" cy="50" rx="8" ry="7" fill="#f43f5e" stroke="#1e1b4b" stroke-width="3"/>
          <path d="M42 50 C18 30 14 65 42 54 Z" fill="#fda4af" stroke="#1e1b4b" stroke-width="3" stroke-linejoin="round"/>
          <path d="M58 50 C82 30 86 65 58 54 Z" fill="#fda4af" stroke="#1e1b4b" stroke-width="3" stroke-linejoin="round"/>
          <path d="M46 56 Q36 82 28 86" stroke="#1e1b4b" stroke-width="3.5" fill="none" stroke-linecap="round"/>
          <path d="M54 56 Q64 82 72 86" stroke="#1e1b4b" stroke-width="3.5" fill="none" stroke-linecap="round"/>
        </svg>`)
      },
      {
        id: 'acc_camera_vintage',
        name: 'Retro 90s Stamp',
        src: svgToUri(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
          <rect x="18" y="28" width="64" height="48" rx="12" fill="#38bdf8" stroke="#1e1b4b" stroke-width="4"/>
          <circle cx="50" cy="52" r="15" fill="#f8fafc" stroke="#1e1b4b" stroke-width="4"/>
          <circle cx="50" cy="52" r="8" fill="#1e1b4b"/>
          <circle cx="70" cy="38" r="4" fill="#fbbf24"/>
          <rect x="30" y="20" width="16" height="8" rx="3" fill="#1e1b4b"/>
        </svg>`)
      }
    ]
  }
]
