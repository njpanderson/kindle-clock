# Picture of the day images

Place the original images for the POTD widget in this folder. Add each image to
`potd.json` so the widget can select it and show its attribution.

## Image list

`potd.json` is a JSON array. Each entry needs a `src` path relative to this
folder. `artist`, `title`, and `year` are optional and are shown as a caption
when supplied.

```json
[
    {
        "src": "my-image.webp",
        "artist": "Artist name",
        "title": "Print title",
        "year": "1931"
    },
    {
        "src": "another-image.jpg",
        "title": "Another print"
    }
]
```

Keep the JSON valid: use double quotes around strings, separate entries with
commas, and don't add comments. The `src` value can include a relative
subfolder path if the image is stored in a subfolder.

The images are shown in list order, advancing once per day and continuing
through the list across New Year. When the last entry is reached, the cycle
starts again.

## Processing and cache

The original files are kept unchanged. On first use, the app uses GD to resize
each image to at most 800 pixels high, lighten it, convert it to 16 grayscale
shades with dithering, and save a PNG derivative under
`storage/images/compressed/potd/`. Subsequent requests reuse that derivative.

If you replace an image but keep the same `src` path, remove its matching
cached derivative from `storage/images/compressed/potd/` to make the app
process the updated original.

This folder is ignored by Git. Keep a separate copy of `potd.json` and the
original image files if you need to back them up or transfer them to another
installation. If Laravel's configuration is cached, refresh the config cache
after editing `potd.json` for changes to take effect.
