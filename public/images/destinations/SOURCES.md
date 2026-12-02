# Bali Scenic destination photography

These six WebP files are local copies of the supplied Pexels photographs. The application loads them from `public/images/destinations/`, never from a remote image URL.

| Local file | Product destination and verified app location | Photographer | Source record | License |
|---|---|---|---|---|
| `jatiluwih.webp` | Sawah Terasering Jatiluwih, Tabanan, Bali | Ilya Batorshin | [Pexels photo 11110076](https://www.pexels.com/photo/landscape-photography-of-rice-terraces-in-bali-indonesia-11110076/) | [Pexels License](https://www.pexels.com/license/) |
| `batur.webp` | Gunung Batur, Kintamani, Bangli, Bali | Andromeda99 / Jeffry Surianto | [Pexels photographer profile](https://www.pexels.com/@andromeda99/) | [Pexels License](https://www.pexels.com/license/) |
| `sekumpul.webp` | Air Terjun Sekumpul, Singaraja, Buleleng, Bali | Joe Fikar | [Pexels photographer profile](https://www.pexels.com/@joefikar/) | [Pexels License](https://www.pexels.com/license/) |
| `bedugul.webp` | Danau Beratan Bedugul, Tabanan, Bali | Wictor Sparrow | Legacy supplied asset; replaced in app by `public/images/bedugul-danau-beratan.webp` | Pexels License (legacy asset) |
| `../bedugul-danau-beratan.webp` | Danau Beratan Bedugul, Tabanan, Bali | Astari28 | [Wikimedia Commons: Danau Beratan Bedugul](https://commons.wikimedia.org/wiki/File:Danau_Beratan_Bedugul.jpg) | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) |
| `nungnung.webp` | Air Terjun Nungnung, Petang, Badung, Bali | Joe Fikar | [Pexels photographer profile](https://www.pexels.com/@joefikar/) | [Pexels License](https://www.pexels.com/license/) |
| `candidasa.webp` | Pantai Pasir Putih, Candidasa, Karangasem, Bali | Tom Fisk | [Pexels photographer profile](https://www.pexels.com/@tomfisk/) | [Pexels License](https://www.pexels.com/license/) |

## Verification notes

- The destination names and administrative locations in the second column are the application records in `database/seeders/DestinationTicketSeeder.php`; the verified local-image mapping is centralized in `Destination::localImageUrls()` and consumed by `Destination::cardImageUrl()` for destination cards.
- Pexels source records identify the photographer and license. Only the Jatiluwih source page currently exposes a matching, destination-specific Pexels photo URL in the supplied asset notes; the other supplied files retain their photographer profile as the source record rather than inventing a photo-page URL.
- The photographs are used as supplied. No remote image hotlink, generated image, or unverified new location claim was added.
