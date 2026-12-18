import type { MetadataRoute } from "next";
import { loadStoreConfig } from "@/server/settings/load";
import { buildPwaManifest } from "@/lib/pwa";

// Install identity comes entirely from configuration: name/short name,
// generated icons (configured favicon or name-initial), brand/mode
// colours. See src/lib/pwa.ts + src/server/pwa-icon.ts.
export default async function manifest(): Promise<MetadataRoute.Manifest> {
  const config = await loadStoreConfig();
  return buildPwaManifest({
    storeName: config.storeName,
    description: config.seo.description || (config.codEnabled
      ? config.content.seoFallbackDescription
      : config.content.seoFallbackDescription.replace(/\s*cash on delivery[^.]*\.?/i, "").trim()),
    brandColor: config.theme.brandColor,
    mode: config.theme.mode,
    favicon: config.theme.favicon,
  });
}
