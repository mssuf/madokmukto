-- Seed the official Gauripur Upazila local-government directory.
-- Source: https://gouripur.mymensingh.gov.bd/pages/static-pages/6970816aa31054345f154518
-- Municipality portal: https://ps.gouripur.mymensingh.gov.bd/
-- These are locality directory records only; wards/villages are added after official verification.
INSERT INTO community_localities (parent_id, locality_type, name_bn, name_en, code, sort_order, is_active)
SELECT NULL, seed.locality_type, seed.name_bn, seed.name_en, seed.code, seed.sort_order, 1
FROM (
    SELECT 'municipality' AS locality_type, 'গৌরীপুর পৌরসভা' AS name_bn, 'Gouripur Municipality' AS name_en, 'GPR-MUN-01' AS code, 1 AS sort_order
    UNION ALL SELECT 'union', 'মইলাকান্দা', 'Mailakanda', 'GPR-UN-01', 2
    UNION ALL SELECT 'union', 'গৌরীপুর', 'Gouripur', 'GPR-UN-02', 3
    UNION ALL SELECT 'union', 'অচিন্তপুর', 'Achintapur', 'GPR-UN-03', 4
    UNION ALL SELECT 'union', 'মাওহা', 'Maoha', 'GPR-UN-04', 5
    UNION ALL SELECT 'union', 'সহনাটি', 'Sahanati', 'GPR-UN-05', 6
    UNION ALL SELECT 'union', 'বোকাইনগর', 'Bokainagar', 'GPR-UN-06', 7
    UNION ALL SELECT 'union', 'রামগোপালপুর', 'Ramgopalpur', 'GPR-UN-07', 8
    UNION ALL SELECT 'union', 'ডৌহাখলা', 'Douhakhola', 'GPR-UN-08', 9
    UNION ALL SELECT 'union', 'ভাংনামারী', 'Bhangnamari', 'GPR-UN-09', 10
    UNION ALL SELECT 'union', 'সিধলা', 'Sidhla', 'GPR-UN-10', 11
) AS seed
WHERE NOT EXISTS (
    SELECT 1 FROM community_localities existing
    WHERE existing.parent_id IS NULL
      AND existing.locality_type = seed.locality_type
      AND existing.name_bn = seed.name_bn
);
