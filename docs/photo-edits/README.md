# Photo edits

The bottle photos on the site are edited copies of the client's originals. The originals stay unchanged in the media library.

## Photos in use (since 25 November 2026)

| Media item | File | Used for | Made from |
|---|---|---|---|
| 196 | `olive-white-750ml-330ml-hd2.jpg` | Home hero | `SD-White-2-Glass-Bottles-750ml-330ml-Label-final-1.jpg` (178) |
| 191 | `olive-classic-olive-green-750ml-hd2.jpg` | Classic Olive Green cards and product 66 | `olive-classic-olive-green-750ml-v3.jpg` (153) |
| 192 | `olive-forest-reserve-750ml-hd2.jpg` | Dark Green – Forest Reserve cards and product 67 | `olive-forest-reserve-750ml-v3.jpg` (154) |
| 193 | `olive-deep-sapphire-blue-750ml-hd2.jpg` | Deep Sapphire Blue cards, About page photo, product 68 | `olive-deep-sapphire-blue-750ml-v3.jpg` (155) |
| 194 | `olive-emerald-green-750ml-hd2.jpg` | Emerald Green Spring cards and product 69 | `SD-Emerald-Green-Glass-Bottle-750ml-Label.jpg` (164) |
| 195 | `olive-emerald-green-750ml-330ml-hd2.jpg` | Products page Range photo, link previews, product 70 | `SDEMER1.jpg` (161) |
| 201 | `olive-pure-white-750ml-hd2.jpg` | Pure White cards on Home and Products | `SD-White-Glass-Bottle-750ml-Label.jpg` (174) |
| 250 | `olive-deep-sapphire-330ml-hd3.jpg` | Shop product 209 | `olive-deep-sapphire-750ml-hd2.jpg` (248), with "750ml" changed to "330ml" |
| 251 | `olive-pure-white-750ml-hd3.jpg` | Shop product 202 | `olive-pure-white-750ml-hd2.jpg` (201), with a "750ml" line added to both labels |
| 247 (not used) | `olive-deep-sapphire-330ml-hd2.jpg` | Replaced by 250 | `SD-Deep-Sapphire-Glass-Bottle-330ml-Label.jpg` (242) |
| 248 | `olive-deep-sapphire-750ml-hd2.jpg` | Shop product 235 | `SD-Deep-Sapphire-Glass-Bottle-750ml-Label-1.jpg` (244) |
| 254 | `olive-pure-white-330ml-hd5.jpg` | Shop product 239 | `SD-Pure-White-Glass-Bottle-330ml-Label.jpg` (245): the small bottle's lettering and "Natural Mineral Water" line match the 750ml photo, and the big label is the 750ml photo's, with "330ml" |
| 253 (not used) | `olive-pure-white-330ml-hd4.jpg` | Replaced by 254 |
| 252 (not used) | `olive-pure-white-330ml-hd3.jpg` | Replaced by 253 |
| 249 (not used) | `olive-pure-white-330ml-hd2.jpg` | Replaced by 252 | `SD-Pure-White-Glass-Bottle-330ml-Label.jpg` (245) |

What the `-hd2` photos have:

- **Sharp at any size.** Each photo was upscaled 4x with Real-ESRGAN and saved at 2560px on its long side (WordPress's limit before it makes a `-scaled` copy). The pages use the full-size file, and Jetpack serves smaller copies to small screens. Before this, the Home hero and the Emerald card used WordPress's 300px "medium" copies stretched to full width, which is why they looked blurred.
- **"Product of United Kingdom" with the Union flag** on every label, big and small, matching the client's sample (`X.jpg`, media item 173). The lettering follows the curve of the label's bottom gold border, sits clear of the border and of the label's divider lines, in a Palatino-style serif: gold on the green and blue labels, cream on the pale Classic Olive label, dark green on the white label. The flag is drawn, not copied, so it stays sharp.
- **No blue banners.** Where the client's original had the blue "Product of United Kingdom" banner, it is removed and the label and its gold border rebuilt behind it.
- **No olive sprig** on the rock in front of the bottles, and no "Design Concepts" plaque.

The lettering and flag are drawn after the upscale, at full resolution, so they are as sharp as the type on a printed label.

The three shop photos added on 1 December 2026 came from newer client renders that already carry "Product of United Kingdom". On the Pure White 330ml photo that lettering is clean, with a proper flag, so it was kept and only the olive sprig removed. On the Deep Sapphire 330ml photo the flags were smudged, so the lettering was removed and redrawn; the Deep Sapphire 750ml photo had none on its big label and a straight blue banner on the bottle, so both now have the curved lettering and flag.

On 1 December 2026 the client asked for each colour's two shop photos to match, differing only in the size. The Deep Sapphire 330ml photo is now the 750ml lake scene with "750ml" on the big label replaced by "330ml", taken from the client's own 330ml render so it is in the label's typeface (`hd/swap330.py`). The Pure White 330ml photo's large "330ml" and "Product of United Kingdom" lettering was then replaced with the same smaller curved lettering and size line as the 750ml photo (`white330b` in `cfg.py`), and its "Natural Mineral Water" line, with the gold bars either side, was swapped for the 750ml photo's, scaled to fit (`hd/nmw.py`). Finally the big label itself was replaced with the 750ml photo's big label, fitted to the same outline, with "750ml" changed to "330ml" (`hd/swaplabel.py`), so the two big labels are identical apart from the size. The 330ml bottle is the client's own. The Pure White 750ml photo now has a "750ml" line under "Natural Mineral Water" on both labels, as the 330ml photo has "330ml" (`hd/ml.py`). Both scenes show the client's 750ml bottle; the client has no 330ml render in the lake scene.

Known limits: the small-bottle labels in the client's renders have some garbled small print (for example "300% NAYUMAL" instead of "100% NATURAL"). That is in the originals and was not changed.

The Playwright range test fails if a page shows one of the originals or an earlier edit, or a 300px copy of a photo.

## Earlier versions (not used, can be deleted)

| Media items | Why replaced |
|---|---|
| 129, 132 | Plaque removed, but the blue banners were still there |
| 135, 136, 139, 140, 141 | Banners replaced, but the gold border was redrawn as a thin flat line, so the lettering sat on it |
| 147, 148, 149 | Bottle labels fixed, but the big labels had no lettering, unlike the Emerald Green one |
| 145, 146, 153, 154, 155 | Capitals lettering with no flag, an olive sprig on the rock, and only about 1000px across |
| 182–187 (`-hd`) | On some labels the lettering was too wide, so "Product" ran into the curved border and the flag touched a divider line |

## The scripts

`hd/` holds the Python pipeline that made the `-hd` photos. It needs Python 3 with Pillow, NumPy, OpenCV, PyTorch and spandrel, two model files in `models/` (`RealESRGAN_x4plus.pth` saved as `x4.pth`, from the Real-ESRGAN GitHub releases, and `big-lama.pt`, from the `Sanster/models` GitHub releases) and the TeX Gyre Pagella font (`fonts-texgyre` on Debian/Ubuntu). Run them from a folder that has `dl/` (the source photos), `models/` and `work/`:

```bash
python3 stage1.py classic        # remove the old lettering or banners, the olive sprig and the plaque (LaMa inpainting)
python3 upscale.py work/classic_s1.png work/classic_x4.png   # 4x Real-ESRGAN upscale, about 3 minutes on 4 CPU cores
python3 render.py classic        # curved lettering and flag at 2.5x the source size
```

`cfg.py` has one entry per photo: the source file, where each label's bottom border runs (three rough points; the script fits the exact curve), the blue banner boxes, and the outlines of the olive sprigs and the plaque. Per label, `w` sets the lettering's width as a share of the border span (0.58 on the big labels, 0.74 on the bottles), `kind` says what to remove first (`caps` for old capitals lettering, `banner` for a blue banner, `poly` for lettering inside an outline, `below` for everything from `top` down to the border, `none` where the label is blank; `smooth` fills plain areas with a simple blend instead of LaMa, which can invent letter-like marks), and `xc` and `lift` move it sideways and up where a label needs it, as on the big label of the 750ml/330ml photo, whose divider lines run lower. A new photo needs its own entry.

`replace-uk-banner.ps1` is the earlier Windows PowerShell script that made the `-v3` photos. It is kept for reference.
