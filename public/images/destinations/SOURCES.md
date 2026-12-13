# Bali Scenic photo sources

The photographs in the first table were matched to their original sources. Pexels entries use the [Pexels License](https://www.pexels.com/license/). Other licenses are listed beside their photographs. The local files are resized WebP copies.

| Local file | Original | Website use |
|---|---|---|
| `public/images/home-hero-coastal-landscape.webp` | [Bali beach with a lighthouse, Tom Fisk](https://www.pexels.com/photo/scenic-aerial-view-of-bali-beach-with-lighthouse-36299199/) | Homepage hero, social preview, and generic article fallback |
| `public/images/destinations/bali-terraces-golden-light.webp` | [Sunlight over Bali's rice terraces, Mikhail Nilov](https://www.pexels.com/photo/beautiful-landscape-with-rays-of-sunlight-6964907/) | Homepage “Find a place, plan a visit”, cropped to fit the existing portrait frame |
| `public/images/destinations/bali-mountain-mist.webp` | [Tropical mountain landscape in Bali, Wictor Sparrow](https://www.pexels.com/photo/tropical-mountain-landscape-in-bali-indonesia-35182278/) | Information hero |
| `public/images/destinations/rice-terraces-landscape.webp` | [Rice terraces in Bali, Ilya Batorshin](https://www.pexels.com/photo/landscape-photography-of-rice-terraces-in-bali-indonesia-11110076/) | Account access and listing backgrounds, and nature travel tips fallback |
| `public/images/destinations/twin-waterfalls.webp` | [Aerial view of Sekumpul, Joe Fikar](https://www.pexels.com/photo/aerial-view-of-sekumpul-waterfall-in-bali-indonesia-19137317/) | Sekumpul cover and fallback, waterfall article fallback, and About |
| `public/images/destinations/forest-waterfall.webp` | [Leke Leke Waterfall, Joe Fikar](https://www.pexels.com/photo/leke-leke-waterfall-flowing-in-the-jungle-bali-indonesia-19160423/) | Decorative Contact backgrounds |
| `public/images/destinations/button.webp` | [Mount Batur under blue skies, Jeffry Surianto](https://www.pexels.com/photo/majestic-mount-batur-under-blue-skies-bali-36341630/) | Original homepage closing banner, matched to its source and restored from Git |
| `public/images/destinations/mount-batur-sunrise.webp` | [Mount Batur in Kintamani, Dana Englich](https://www.pexels.com/photo/landscape-of-a-batur-volcano-in-bali-indonesia-5985994/) | Batur cover, Destinations hero, and About |
| `public/images/destinations/mount-batur-clouds.webp` | [Mount Batur in clouds, Julia Volk](https://www.pexels.com/photo/clouds-obscuring-mount-batur-in-bali-indonesia-5769316/) | Batur gallery, Contact hero, and editorial and account backgrounds |
| `public/images/destinations/kelingking-bay.webp` | [Kelingking Beach, Phonsay Phothisomphane](https://www.pexels.com/photo/kelingking-beach-bali-indonesia-16582229/) | Kelingking cover and About hero |
| `public/images/destinations/kelingking-aerial.webp` | [Kelingking Beach from above, Kai](https://www.pexels.com/photo/stunning-aerial-view-of-kelingking-beach-bali-29215594/) | Kelingking gallery |
| `public/images/destinations/jatiluwih-valley.webp` | [Jatiluwih rice terraces, Tina P.](https://www.pexels.com/photo/stunning-terraced-rice-fields-in-bali-indonesia-34136175/) | Jatiluwih cover, About, and nature travel tips cover |
| `public/images/destinations/jatiluwih-path.webp` | [Jatiluwih terraces, Evert jan Hoek](https://www.pexels.com/photo/serene-rice-terraces-in-jatiluwih-bali-36133243/) | Jatiluwih gallery |
| `public/images/destinations/beratan-temple.webp` | [Ulun Danu Beratan, alleksana](https://www.pexels.com/photo/ulun-danu-beratan-temple-in-indonesia-4239546/) | Beratan cover |
| `public/images/destinations/beratan-lakeside.webp` | [Ulun Danu Beratan from the lake, Kharl Anthony Paica](https://www.pexels.com/photo/pura-ulun-danu-beratan-temple-on-bali-16482208/) | Beratan gallery, About closing photo, and nature etiquette cover |
| `public/images/destinations/nungnung-bridge.webp` | [Waterfall bridge, Oliver Sjöström](https://www.pexels.com/photo/two-person-carrying-black-inflatable-pool-float-on-brown-wooden-bridge-near-waterfalls-1020016/). [PhotoSpot identifies this exact photo as Nungnung](https://www.photospot.co/spot.php?id=139). | Nungnung cover |
| `public/images/destinations/nungnung-waterfall-gallery.webp` | [Nungnung Waterfall, Oliver Sjöström](https://unsplash.com/photos/man-holding-gray-and-black-ring-buoy-0GXUKNeBY80), [Unsplash License](https://unsplash.com/license). The photographer lists Nungnung Waterfall as the location. | Nungnung gallery |
| `public/images/destinations/virgin-beach-cover.webp` | [Virgin Beach shoreline, Tisa0603](https://commons.wikimedia.org/wiki/File:Tempat_Duduk_bersantai_di_Virgin_Beach_Bali.jpg), [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/). [The original is also identified as the beach between Bugbug and Perasi](https://www.balisama.com/beaches/virgin-beach). | Pantai Pasir Putih cover |
| `public/images/destinations/virgin-beach-gallery.webp` | [Virgin Beach, Tisa0603](https://commons.wikimedia.org/wiki/File:Virgin_Beach_Bali.jpg), [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/). [The photograph is also listed under Virgin Beach near Perasi](https://domabali.com/en/bali/candidasa-padangbai/virgin-beach/). | Pantai Pasir Putih gallery |
| `public/images/destinations/sekumpul-ravine.webp` | [Sekumpul waterfalls, Vladimir Konoplev](https://www.pexels.com/photo/waterfalls-in-the-middle-of-the-jungle-10740706/) | Sekumpul gallery and waterfall article cover |

`DestinationPhotographySeeder` fills empty or missing covers and galleries from the first table and preserves existing files. It stores cover copies under `verified-photos/` with separate paths per record.

The original Batur banner was restored during the re-audit. The Nungnung gallery uses the photographer's Unsplash version of the same scene as the old Pexels photo now that the exact location is verified.

For new uploads, verify the exact location, original source, and license, then record them here or in the administrator's source records. Include attribution on the site wherever the license requires it. Admin photo uploads are stored as WebP with a 1,920-pixel longest edge and require PHP GD with WebP support. Branding and Field Notes vectors are documented in DESIGN.md.

## Destination gallery audit, 13 December 2026

Each photo count includes the separate cover. Storage includes the cover, displayed gallery files, and any 640-pixel WebP variants.

| Destination | Before | After | Local bytes |
|---|---:|---:|---:|
| Pantai Kelingking | 2 | 5 | 2,164,238 |
| Sawah Terasering Jatiluwih | 2 | 5 | 1,725,532 |
| Gunung Batur | 2 | 5 | 959,010 |
| Air Terjun Sekumpul | 2 | 5 | 3,165,108 |
| Danau Beratan Bedugul | 2 | 5 | 1,101,306 |
| Air Terjun Nungnung | 2 | 3 | 820,254 |
| Pantai Pasir Putih | 2 | 5 | 1,410,962 |
| Hutan Mangrove Ngurah Rai | 2 | 5 | 2,478,762 |
| **Total** | **16** | **38** | **13,825,172** |

The 22 new photos add 7,611,692 bytes (7.26 MiB) across 42 WebP files, including 20 smaller variants. Total gallery storage is 13,825,172 bytes (13.19 MiB).

### Imported images

All files are under `public/images/destinations/gallery/`. Each photograph is attributed on its destination page to the photographer or rights holder, with the original title, source, license, and a note on the WebP conversion. Resized or cropped derivatives retain their source license. Wikimedia Commons hosts the licensed files listed below. Flickr hosts the original upload for the added Nungnung photo.

| Destination | Local file | Original and photographer | License | Location evidence |
|---|---|---|---|---|
| Pantai Kelingking | `kelingking-peninsula-from-above.webp` | [Kelingking Beach aerial 2026 03.jpg](<https://commons.wikimedia.org/wiki/File:Kelingking_Beach_aerial_2026_03.jpg>) by FBilula | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0) | Photographer names Kelingking Beach and geotags the headland. Coordinates -8.751994, 115.473394. |
| Pantai Kelingking | `kelingking-cliff-stairway.webp` | [Kelingking Beach (2022).jpg](<https://commons.wikimedia.org/wiki/File:Kelingking_Beach_(2022).jpg>) by LukeTriton | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0) | Photographer names Kelingking Beach and geotags the cliff trail. Coordinates -8.751450, 115.474122. |
| Pantai Kelingking | `kelingking-cliff-and-surf.webp` | [Kelingking Beach (T-Rex Bay) of Nusa Penida, Bali (2025) - img 05.jpg](<https://commons.wikimedia.org/wiki/File:Kelingking_Beach_(T-Rex_Bay)_of_Nusa_Penida,_Bali_(2025)_-_img_05.jpg>) by Chainwit | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0) | Photographer’s Kelingking series names and geotags the location. Coordinates -8.751450, 115.474067. |
| Sawah Terasering Jatiluwih | `jatiluwih-terraces-under-clouds.webp` | [Jatiluwih paddy fields, Bali; August 2014.jpg](<https://commons.wikimedia.org/wiki/File:Jatiluwih_paddy_fields,_Bali;_August_2014.jpg>) by Roberto Faccenda from Canale CN, Italy | [CC BY-SA 2.0](https://creativecommons.org/licenses/by-sa/2.0) | Photographer names the Jatiluwih paddies and gives a camera location in the terraces. Coordinates -8.370816, 115.138272. |
| Sawah Terasering Jatiluwih | `jatiluwih-rice-shoots-and-huts.webp` | [Bali- Jatiluwih rice terraces - 50281829296.jpg](<https://commons.wikimedia.org/wiki/File:Bali-_Jatiluwih_rice_terraces_-_50281829296.jpg>) by Jorge Franganillo | [CC BY 2.0](https://creativecommons.org/licenses/by/2.0) | Photographer names Jatiluwih and geotags the terraces. Coordinates -8.370310, 115.131372. |
| Sawah Terasering Jatiluwih | `jatiluwih-cycling-at-harvest.webp` | [Bali ebike cycling jatiluwih UNESCO fahrrad bersepda fietsen harvest time.jpg](<https://commons.wikimedia.org/wiki/File:Bali_ebike_cycling_jatiluwih_UNESCO_fahrrad_bersepda_fietsen_harvest_time.jpg>) by Imacim | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0) | Photographer names the Jatiluwih World Heritage site in the description of the cycling route. |
| Gunung Batur | `batur-volcanic-slopes.webp` | [Kintamani - Gunung Batur - 49817610343.jpg](<https://commons.wikimedia.org/wiki/File:Kintamani_-_Gunung_Batur_-_49817610343.jpg>) by Jorge Franganillo | [CC BY 2.0](https://creativecommons.org/licenses/by/2.0) | Photographer’s Kintamani series identifies Gunung Batur and geotags the viewpoint. Coordinates -8.282699, 115.364251. |
| Gunung Batur | `batur-volcano-and-shrine.webp` | [Batur Volcano From The Crater Rim (183444551).jpeg](<https://commons.wikimedia.org/wiki/File:Batur_Volcano_From_The_Crater_Rim_(183444551).jpeg>) by Pablo Guerrero | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0) | Photographer identifies the Batur caldera and geotags the shot. Coordinates -8.240130, 115.377494. |
| Gunung Batur | `batur-lava-field-from-above.webp` | [From Mount Batur (31398146930).jpg](<https://commons.wikimedia.org/wiki/File:From_Mount_Batur_(31398146930).jpg>) by Ilya Yakubovich | [CC BY-SA 2.0](https://creativecommons.org/licenses/by-sa/2.0) | Photographer identifies the southwest view from the mountain. |
| Air Terjun Sekumpul | `sekumpul-cascades-from-stream.webp` | [Keindahan Air Terjun Sekumpul.jpg](<https://commons.wikimedia.org/wiki/File:Keindahan_Air_Terjun_Sekumpul.jpg>) by Putu Andika Panendra | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0) | Photographer identifies the falls in Desa Sekumpul, Sawan, Buleleng. |
| Air Terjun Sekumpul | `sekumpul-riverside-walk.webp` | [Sekumpul-cious.jpg](<https://commons.wikimedia.org/wiki/File:Sekumpul-cious.jpg>) by Ciousmagz | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0) | Photographer identifies the river approach as part of the Sekumpul waterfall visit. |
| Air Terjun Sekumpul | `sekumpul-water-over-rocks.webp` | [Air Terjun Sekumpul.jpg](<https://commons.wikimedia.org/wiki/File:Air_Terjun_Sekumpul.jpg>) by Nyoman Gita Astadi | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0) | Photographer identifies the twin falls in Buleleng. |
| Danau Beratan Bedugul | `beratan-view-from-a-boat.webp` | [Speedboat di Danau Beratan, Bedugul.jpg](<https://commons.wikimedia.org/wiki/File:Speedboat_di_Danau_Beratan,_Bedugul.jpg>) by Susan.wibowo | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0) | Photographer names Danau Beratan, Bedugul, in the title and description. |
| Danau Beratan Bedugul | `beratan-lakeshore-boats.webp` | [Lake Bratan, Bali.jpg](<https://commons.wikimedia.org/wiki/File:Lake_Bratan,_Bali.jpg>) by Rayansharif | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0) | Photographer identifies Lake Bratan in the caption. |
| Danau Beratan Bedugul | `beratan-temple-naga-statues.webp` | [015 Naga Heads, Pura Ulun Danu Beratan, Bali, photograph by Anandajoti Bhikkhu.jpg](<https://commons.wikimedia.org/wiki/File:015_Naga_Heads,_Pura_Ulun_Danu_Beratan,_Bali,_photograph_by_Anandajoti_Bhikkhu.jpg>) by Anandajoti | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0) | Photographer identifies the naga figures at Pura Ulun Danu Beratan. |
| Air Terjun Nungnung | `nungnung-falls-and-forest.webp` | [Bali waterfall Nung-Nung, Badung](<https://www.flickr.com/photos/tiket2/51859147881/>) by www.tiket2.com | [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/) | Flickr publisher identifies Bali’s Nung-Nung waterfall in Badung and supplies the CC BY 2.0 license. |
| Pantai Pasir Putih | `virgin-beach-rocky-headland.webp` | [Virgin Beach Karangasem Bali.jpg](<https://commons.wikimedia.org/wiki/File:Virgin_Beach_Karangasem_Bali.jpg>) by Annidafattiya | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0) | Photographer names Virgin Beach in Karangasem and geotags the shoreline. Coordinates -8.498442, 115.611939. |
| Pantai Pasir Putih | `virgin-beach-breaking-waves.webp` | [Ombak Virgin Beach Karangasem Bali.jpg](<https://commons.wikimedia.org/wiki/File:Ombak_Virgin_Beach_Karangasem_Bali.jpg>) by Annidafattiya | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0) | Photographer names Virgin Beach in Karangasem and geotags the surf. Coordinates -8.498414, 115.611908. |
| Pantai Pasir Putih | `virgin-beach-outrigger-boats.webp` | [Bali Virgin Beach fishing boat.jpg](<https://commons.wikimedia.org/wiki/File:Bali_Virgin_Beach_fishing_boat.jpg>) by Bahtboy | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0) | Photographer identifies the location as Virgin Beach, Bali, in the original filename. |
| Hutan Mangrove Ngurah Rai | `ngurah-rai-benoa-tidal-forest.webp` | [Benoa Bali Indonesia-Mangrove-forest-02.jpg](<https://commons.wikimedia.org/wiki/File:Benoa_Bali_Indonesia-Mangrove-forest-02.jpg>) by CEphoto, Uwe Aranas | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0) | Photograph shows the Benoa mangrove fringe. The source geotag pins the harbor approach beside the mapped Tahura forest. Coordinates -8.737664, 115.210528. |
| Hutan Mangrove Ngurah Rai | `ngurah-rai-benoa-mangrove-roots.webp` | [Benoa Bali Indonesia-Mangrove-forest-01.jpg](<https://commons.wikimedia.org/wiki/File:Benoa_Bali_Indonesia-Mangrove-forest-01.jpg>) by CEphoto, Uwe Aranas | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0) | Photograph shows the Benoa mangrove fringe. The source geotag pins the harbor approach beside the mapped Tahura forest. Coordinates -8.737664, 115.210528. |
| Hutan Mangrove Ngurah Rai | `ngurah-rai-benoa-tidal-flats.webp` | [Tanjung Benoa, dilihat dari arah taman Mangrove Ngurah Rai - panoramio.jpg](<https://commons.wikimedia.org/wiki/File:Tanjung_Benoa,_dilihat_dari_arah_taman_Mangrove_Ngurah_Rai_-_panoramio.jpg>) by musnahterinjak | [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0) | Photographer identifies the viewpoint as Tahura Ngurah Rai and includes a camera geotag. Coordinates -8.733793, 115.196916. |

### Outstanding source checks

- **Air Terjun Nungnung.** Two more photos are needed to reach five. Additional search matches had restricted reuse, unidentified originals, or duplicated a retained image. The third-party [Bali Reply listing](https://www.balireply.com/waterfalls/nungnung/) points to the original Flickr photograph by www.tiket2.com. Flickr’s [oEmbed record](https://www.flickr.com/services/oembed/?url=https%3A%2F%2Fwww.flickr.com%2Fphotos%2F61713368%40N07%2F51859147881%2F&format=json) confirms the license.
- **Hutan Mangrove Ngurah Rai.** The existing cover matches [Gingsoel Classwar’s Pexels photograph](https://www.pexels.com/photo/woman-walking-on-a-wooden-mangrove-boardwalk-in-bali-36473545/) under the Pexels License. The original identifies Bali and gives no exact park location. The existing gallery photograph of moored boats has no confirmed source, location, or reuse terms. Both existing uploads were retained. All three imports have source records for the park or its Benoa Bay mangrove fringe. The [2024 Tahura Ngurah Rai mapping study](https://ejournal.undip.ac.id/index.php/ilmulingkungan/article/download/55885/pdf) documents the Benoa Bay forest area.

### Apply the gallery assets in another environment

Deploy the files and run `php artisan db:seed --class=DestinationGallerySeeder` against that environment’s existing destination database. In installations that still need the original cover and gallery set, apply `DestinationPhotographySeeder` first. Back up and carry over the public storage disk to preserve existing uploaded covers and images. The gallery seeder uses relative paths, appends by the current sort order and checks for exact duplicates and the five-photo target on each run.
