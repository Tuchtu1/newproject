/** @type {import('tailwindcss').Config} */
// สีหลักผูกกับตัวแปร CSS เพื่อให้ผู้ใช้เลือกสีธีมเองได้ (รองรับ /opacity ผ่าน color-mix)
const v = (name) => ({ opacityValue }) =>
  opacityValue === undefined || opacityValue === "1" ? `var(${name})` : `color-mix(in srgb, var(${name}) calc(${opacityValue} * 100%), transparent)`;
module.exports = {
  content: ["./app/Views/**/*.php", "./app/Helpers/**/*.php", "./public/assets/js/**/*.js"],
  darkMode: "class",
  theme: {
    extend: {
      fontFamily: {
        sans: ["IBM Plex Sans Thai", "Sarabun", "system-ui", "sans-serif"],
        body: ["IBM Plex Sans Thai", "Sarabun", "sans-serif"],
      },
      colors: {
        sbpac: { 50: v("--brand-soft"), 100: v("--brand-soft"), 400: v("--brand"), 500: v("--brand"), 600: v("--brand"), 700: v("--brand-hover"), 800: "#172554", 900: "#0f172a", 950: "#0a1022" },
        forest: { 50: "#ecfdf5", 100: "#d1fae5", 400: "#34d399", 500: "#10b981", 600: "#059669", 700: "#047857", 900: "#064e3b" },
        royal: { 50: "#fefce8", 100: "#fbf3d0", 300: "#ecd27a", 400: "#e2c056", 500: "#d4af37", 600: "#b89225", 700: "#8f6f17", 900: "#422006" },
        alert: { red: "#dc3c3d", amber: "#fbb315", green: "#0aac23" },
      },
      borderRadius: { md: "var(--r-sm)", lg: "var(--r-md)", xl: "var(--r-lg)", "2xl": "var(--r-lg)", "3xl": "var(--r-xl)" },
      boxShadow: {
        glass: "none",
        glow: "0 0 0 1px rgba(212,175,55,.35), 0 10px 40px -10px rgba(212,175,55,.45)",
      },
      keyframes: {
        "fade-up": { "0%": { opacity: 0 }, "100%": { opacity: 1 } },
        "pulse-ring": { "0%": { boxShadow: "0 0 0 0 rgba(220,60,61,.55)" }, "70%": { boxShadow: "0 0 0 14px rgba(220,60,61,0)" }, "100%": { boxShadow: "0 0 0 0 rgba(220,60,61,0)" } },
        aurora: { "0%,100%": { transform: "translate(0,0) scale(1)" }, "50%": { transform: "translate(6%, -8%) scale(1.15)" } },
        marquee: { "0%": { transform: "translateX(0)" }, "100%": { transform: "translateX(-50%)" } },
        shimmer: { "0%": { backgroundPosition: "-400px 0" }, "100%": { backgroundPosition: "400px 0" } },
        float: { "0%,100%": { transform: "translateY(0)" }, "50%": { transform: "translateY(-6px)" } },
      },
      animation: {
        "fade-up": "fade-up .4s ease both",
        "pulse-ring": "pulse-ring 1.8s infinite",
        aurora: "aurora 14s ease-in-out infinite",
        marquee: "marquee 40s linear infinite",
        shimmer: "shimmer 1.4s linear infinite",
        float: "float 5s ease-in-out infinite",
      },
    },
  },
  plugins: [require("@tailwindcss/forms"), require("@tailwindcss/typography")],
};
