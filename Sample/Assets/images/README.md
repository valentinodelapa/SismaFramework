# SismaFramework - Immagini Social e Favicon

Questa cartella contiene le immagini per SEO, social media e branding.

## File creati

### Favicon
- `favicon.svg` - Favicon SVG vettoriale (consigliato per browser moderni)
- `favicon-32x32.png`, `favicon-16x16.png` - Favicon PNG per i browser che non supportano SVG
- `apple-touch-icon.png` - Icona 180x180px per iOS

### Immagini Social
- `sisma-og-image.svg` / `sisma-og-image.png` - Open Graph image (1200x630px) per Facebook/LinkedIn
- `sisma-twitter-card.svg` / `sisma-twitter-card.png` - Twitter Card image (1200x600px)

I file SVG sono i sorgenti; i PNG, referenziati dai meta tag del layout, ne sono la conversione e vanno rigenerati a ogni modifica di un SVG.

## Conversione da SVG a PNG

Per rigenerare i PNG dai file SVG, puoi usare uno di questi metodi:

### Metodo 1: ImageMagick (consigliato)

```bash
# Installa ImageMagick se non lo hai già
# Windows: https://imagemagick.org/script/download.php
# Linux: apt-get install imagemagick
# macOS: brew install imagemagick

# Converti Open Graph image
magick sisma-og-image.svg -resize 1200x630 sisma-og-image.png

# Converti Twitter Card
magick sisma-twitter-card.svg -resize 1200x600 sisma-twitter-card.png

# Crea favicon PNG in diverse dimensioni
magick favicon.svg -resize 32x32 favicon-32x32.png
magick favicon.svg -resize 16x16 favicon-16x16.png
magick favicon.svg -resize 180x180 apple-touch-icon.png
```

### Metodo 2: Inkscape

```bash
# Installa Inkscape: https://inkscape.org/

# Converti con Inkscape
inkscape sisma-og-image.svg --export-filename=sisma-og-image.png --export-width=1200 --export-height=630
inkscape sisma-twitter-card.svg --export-filename=sisma-twitter-card.png --export-width=1200 --export-height=600
inkscape favicon.svg --export-filename=favicon-32x32.png --export-width=32 --export-height=32
inkscape favicon.svg --export-filename=favicon-16x16.png --export-width=16 --export-height=16
inkscape favicon.svg --export-filename=apple-touch-icon.png --export-width=180 --export-height=180
```

### Metodo 3: Online (più semplice)

1. Vai su https://cloudconvert.com/svg-to-png
2. Carica i file SVG
3. Imposta le dimensioni:
   - `sisma-og-image.svg` → 1200x630px
   - `sisma-twitter-card.svg` → 1200x600px
   - `favicon.svg` → 32x32px, 16x16px, 180x180px
4. Scarica i PNG generati

### Metodo 4: GIMP

1. Apri GIMP
2. File → Apri → Seleziona il file SVG
3. Imposta le dimensioni richieste
4. File → Esporta come PNG

Il segno ✓ dei testi delle immagini social richiede un font che lo contenga (es. DejaVu Sans), oltre ad Arial o a un suo equivalente metrico come Liberation Sans.

## Personalizzazione

Se vuoi modificare il design:
1. Apri i file SVG con un editor (Inkscape, Adobe Illustrator, o anche un text editor)
2. Modifica colori, testo, o layout
3. Salva e riconverti in PNG

## Note

- I file SVG utilizzano il gradient brand colors (#4a90e2 → #7b68ee)
- Le immagini social includono il logo e le feature principali
- Il favicon è semplice e riconoscibile anche a piccole dimensioni
- Le immagini sono servite dal Dispatcher come risorse statiche del modulo, all'indirizzo `/Sample/Assets/images/`
