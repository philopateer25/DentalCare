import { __ } from '../../i18n';
/**
 * Clinical option lists shared by the Chart workspace and the legacy odontogram page.
 * (Moved out of Pages/Dental/Test3DOdontogram.tsx so the workspace can use them without
 * loading the 3D engine.)
 */

export const DIAGNOSIS_OPTIONS = [
  { value: '', label: __("Select Clinical Diagnosis...") },
  { value: 'Reversible Pulpitis', label: __("Reversible Pulpitis (Sensitivity to Cold/Sweet)") },
  { value: 'Irreversible Pulpitis', label: __("Irreversible Pulpitis (Spontaneous Throbbing)") },
  { value: 'Pulpal Necrosis', label: __("Pulpal Necrosis (Non-Vital Pulp)") },
  { value: 'Acute Apical Abscess', label: __("Acute Apical Abscess (Localized Swelling)") },
  { value: 'Chronic Apical Periodontitis', label: __("Chronic Apical Periodontitis (Radiolucency)") },
  { value: 'Enamel Fracture', label: __("Enamel Fracture / Chipped Incisal Edge") },
  { value: 'Dentin Fracture', label: __("Uncomplicated Crown Fracture (Dentin)") },
  { value: 'Crown-Root Fracture', label: __("Complicated Crown-Root Fracture") },
  { value: 'Incipient Caries', label: __("Incipient Enamel Demineralization (White Spot)") },
  { value: 'Gingival Recession', label: __("Cervical Gingival Recession") },
  { value: 'Deep Periodontal Pocket', label: __("Periodontitis (Pocket > 5mm)") },
  { value: 'Food Impaction', label: __("Interproximal Open Contact / Food Impaction") },
  { value: 'Pathological Mobility', label: __("Tooth Mobility / Trauma From Occlusion") },
  { value: 'Severe Bruxism / Attrition', label: __("Severe Attrition / Bruxism Facet") },
  { value: 'Cervical Abfraction', label: __("Cervical Abfraction / Wedge Defect") },
  { value: 'Acid Erosion', label: __("Enamel Acid Erosion (GERD / Bulimia)") },
  { value: 'Partially Impacted', label: __("Partially Impacted / Pericoronitis") },
];

export const SEVERITY_OPTIONS = [
  { value: '', label: __("Select Severity / Depth...") },
  { value: 'Mild / Initial', label: __("Mild (Enamel / Reversible)") },
  { value: 'Moderate / Localized', label: __("Moderate (Dentin Involvement)") },
  { value: 'Severe / Deep', label: __("Severe (Near Pulp / Deep Pocket)") },
  { value: 'Critical / Acute', label: __("Critical (Pulp Exposure / Acute Abscess)") },
];

export const URGENCY_OPTIONS = [
  { value: '', label: __("Select Treatment Priority...") },
  { value: 'Routine', label: __("Routine (Elective / Next Recall)") },
  { value: 'Priority', label: __("Priority (Schedule Within 1-2 Weeks)") },
  { value: 'Urgent / Emergency', label: __("Urgent (Emergency Same-Day)") },
  { value: 'Observation', label: __("Observation (Monitor Next Visit)") },
];

export const MOBILITY_OPTIONS = [
  { value: '', label: __("Select Mobility Grade...") },
  { value: 'Grade 0 (Physiologic)', label: __("Grade 0: Physiologic Mobility (Normal)") },
  { value: 'Grade I (< 1mm)', label: __("Grade I: Slight Mobility (< 1mm Horizontal)") },
  { value: 'Grade II (> 1mm)', label: __("Grade II: Moderate Mobility (> 1mm Horizontal)") },
  { value: 'Grade III (Vertical)', label: __("Grade III: Severe Horizontal & Vertical Mobility") },
];

export const PLAN_TEMPLATES = [
  'Comprehensive Oral Rehabilitation',
  'Restorative & Esthetic Smile Design',
  'Endodontic Therapy & Core Buildup',
  'Periodontal Scaling & Maintenance',
  'Prosthodontic Crown & Bridge Plan',
  'Oral Surgery & Implant Protocol',
  'Orthodontic Alignment Plan',
  'Emergency Palliative Protocol',
];

export const CARIES_DEPTH_OPTIONS = [
  { value: '', label: __("Select Depth...") },
  { value: 'D1 - Incipient Enamel', label: __("D1: Incipient Enamel (Non-Cavitated)") },
  { value: 'D2 - Shallow Dentin', label: __("D2: Shallow Dentin (Outer 1/3)") },
  { value: 'D3 - Deep Dentin', label: __("D3: Deep Dentin (Inner 1/3)") },
  { value: 'D4 - Pulp-Approaching', label: __("D4: Pulp-Approaching (<0.5mm RDT)") },
];

export const CARIES_CLASS_OPTIONS = [
  { value: '', label: __("Select G.V. Black Class...") },
  { value: 'Class I', label: __("Class I: Pits & Fissures (Occlusal/B/L)") },
  { value: 'Class II', label: __("Class II: Proximal Posterior (MO/DO/MOD)") },
  { value: 'Class III', label: __("Class III: Proximal Anterior (No Incisal Angle)") },
  { value: 'Class IV', label: __("Class IV: Proximal Anterior with Incisal Angle") },
  { value: 'Class V', label: __("Class V: Gingival / Cervical Third") },
  { value: 'Class VI', label: __("Class VI: Cusp Tip / Incisal Edge") },
];

export const CROWN_MATERIAL_OPTIONS = [
  { value: '', label: __("Select Crown Material...") },
  { value: 'High-Translucency Zirconia', label: __("High-Translucency Zirconia (Monolithic)") },
  { value: 'IPS E-Max Lithium Disilicate', label: __("IPS E-Max Lithium Disilicate") },
  { value: 'Porcelain Fused to High Noble (PFM)', label: __("Porcelain Fused to Metal (PFM)") },
  { value: 'Full Cast Gold Alloy', label: __("Full Cast Gold (Type III)") },
  { value: 'PMMA Long-Term Provisional', label: __("PMMA Long-Term Provisional") },
];

export const CROWN_MARGIN_OPTIONS = [
  { value: '', label: __("Select Margin Fit...") },
  { value: 'Supragingival Chamfer', label: __("Supragingival Chamfer (0.5mm Coronal)") },
  { value: 'Equigingival Shoulder', label: __("Equigingival Shoulder") },
  { value: 'Subgingival Chamfer', label: __("Subgingival Chamfer (0.5mm Sulcus)") },
  { value: 'Open Margin / Microleakage', label: __("Open Margin / Microleakage Present") },
  { value: 'Overcontoured Shelf', label: __("Overcontoured Margin Shelf") },
];

export const PULP_DIAGNOSIS_OPTIONS = [
  { value: '', label: __("Select Pulpal Diagnosis...") },
  { value: 'Normal Vital Pulp', label: __("Normal Vital Pulp") },
  { value: 'Reversible Pulpitis', label: __("Reversible Pulpitis (Sensitivity to Cold)") },
  { value: 'Symptomatic Irreversible Pulpitis', label: __("Symptomatic Irreversible Pulpitis") },
  { value: 'Asymptomatic Irreversible Pulpitis', label: __("Asymptomatic Irreversible Pulpitis") },
  { value: 'Pulpal Necrosis', label: __("Pulpal Necrosis (Non-Vital)") },
  { value: 'Previously Treated', label: __("Previously Treated Canal") },
];

export const PERIAPICAL_DIAGNOSIS_OPTIONS = [
  { value: '', label: __("Select Periapical Diagnosis...") },
  { value: 'Normal Apical Tissues', label: __("Normal Apical Tissues") },
  { value: 'Symptomatic Apical Periodontitis', label: __("Symptomatic Apical Periodontitis") },
  { value: 'Asymptomatic Apical Periodontitis', label: __("Asymptomatic Apical Periodontitis") },
  { value: 'Acute Apical Abscess', label: __("Acute Apical Abscess (Swelling)") },
  { value: 'Chronic Apical Abscess', label: __("Chronic Apical Abscess (Sinus Tract)") },
];

export const CANALS_COUNT_OPTIONS = [
  { value: '', label: __("Select Canal Count...") },
  { value: '1 Canal', label: __("1 Canal (Single Straight)") },
  { value: '2 Canals', label: __("2 Canals") },
  { value: '3 Canals', label: __("3 Canals (MB, DB, Palatal)") },
  { value: '4 Canals', label: __("4 Canals (MB1, MB2 Located)") },
];

export const IMPLANT_BRAND_OPTIONS = [
  { value: '', label: __("Select Implant System...") },
  { value: 'Straumann BLX / Roxolid', label: __("Straumann (BLX / Roxolid SLActive)") },
  { value: 'Nobel Biocare Active', label: __("Nobel Biocare (NobelActive Conical)") },
  { value: 'Osstem TSIII SA', label: __("Osstem (TSIII SA / Hiossen ETIII)") },
  { value: 'Zimmer Tapered Screw-Vent', label: __("Zimmer Biomet (TSV Internal Hex)") },
  { value: 'BioHorizons Laser-Lok', label: __("BioHorizons (Tapered Internal Laser-Lok)") },
  { value: 'Megagen AnyRidge', label: __("Megagen (AnyRidge / BlueDiamond)") },
];

export const IMPLANT_DIAMETER_OPTIONS = [
  { value: '', label: __("Select Diameter...") },
  { value: '3.0 mm', label: __("3.0 mm (Narrow Platform)") },
  { value: '3.5 mm', label: __("3.5 mm (Standard Anterior)") },
  { value: '4.1 mm', label: __("4.1 mm (Standard Posterior)") },
  { value: '4.5 mm', label: __("4.5 mm (Wide Platform)") },
  { value: '5.0 mm', label: __("5.0 mm (Ultra-Wide Molar)") },
];

export const IMPLANT_LENGTH_OPTIONS = [
  { value: '', label: __("Select Length...") },
  { value: '8.0 mm', label: __("8.0 mm (Short Fixture)") },
  { value: '10.0 mm', label: __("10.0 mm (Standard Length)") },
  { value: '11.5 mm', label: __("11.5 mm (Standard Long)") },
  { value: '13.0 mm', label: __("13.0 mm (Long Fixture)") },
  { value: '16.0 mm', label: __("16.0 mm (Zygomatic / Extended)") },
];

export const EXTRACTION_REASON_OPTIONS = [
  { value: '', label: __("Select Extraction Indication...") },
  { value: 'Non-Restorable Caries', label: __("Severe Non-Restorable Caries") },
  { value: 'Advanced Periodontitis', label: __("Advanced Periodontitis (Grade III Mobility)") },
  { value: 'Vertical Root Fracture', label: __("Vertical Root Fracture / Split") },
  { value: 'Orthodontic Serial', label: __("Serial Orthodontic Extraction") },
  { value: 'Impacted / Pericoronitis', label: __("Impacted Third Molar / Pericoronitis") },
];

export const PROCEDURE_CATEGORIES = [
  {
    category: 'Restorative',
    procedures: [
      { code: 'D2330', name: 'Composite - 1 Surface, Anterior ($120)' },
      { code: 'D2331', name: 'Composite - 2 Surfaces, Anterior ($160)' },
      { code: 'D2391', name: 'Composite - 1 Surface, Posterior ($140)' },
      { code: 'D2392', name: 'Composite - 2 Surfaces, Posterior ($190)' },
      { code: 'D2393', name: 'Composite - 3+ Surfaces, Posterior ($240)' },
      { code: 'D2950', name: 'Core Buildup, Including Any Pins ($180)' },
    ],
  },
  {
    category: 'Endodontics',
    procedures: [
      { code: 'D3310', name: 'Root Canal Therapy - Anterior ($450)' },
      { code: 'D3320', name: 'Root Canal Therapy - Premolar ($600)' },
      { code: 'D3330', name: 'Root Canal Therapy - Molar ($850)' },
      { code: 'D3410', name: 'Apicoectomy - Anterior ($400)' },
    ],
  },
  {
    category: 'Prosthodontics & Implants',
    procedures: [
      { code: 'D2740', name: 'Crown - Porcelain / Ceramic (Zirconia) ($750)' },
      { code: 'D2750', name: 'Crown - Porcelain Fused to High Noble ($650)' },
      { code: 'D6010', name: 'Surgical Placement of Implant Body ($1,200)' },
      { code: 'D6058', name: 'Abutment Supported Ceramic Crown ($850)' },
    ],
  },
  {
    category: 'Oral Surgery & Periodontics',
    procedures: [
      { code: 'D7140', name: 'Extraction, Erupted Tooth ($110)' },
      { code: 'D7210', name: 'Surgical Removal of Erupted Tooth ($220)' },
      { code: 'D4341', name: 'Periodontal Scaling & Root Planing ($150)' },
      { code: 'D1351', name: 'Pit & Fissure Sealant ($45)' },
    ],
  },
];

export const ANESTHESIA_OPTIONS = [
  { value: '', label: __("Select Anesthesia (Optional)...") },
  { value: 'Lidocaine 2% with 1:100,000 Epinephrine', label: __("Lidocaine 2% with 1:100k Epi (Standard)") },
  { value: 'Articaine 4% with 1:100,000 Epinephrine', label: __("Articaine 4% with 1:100k Epi (Septocaine)") },
  { value: 'Mepivacaine 3% Plain (No Epinephrine)', label: __("Mepivacaine 3% Plain (Cardiac Safe)") },
  { value: 'Bupivacaine 0.5% with 1:200,000 Epinephrine', label: __("Bupivacaine 0.5% with 1:200k Epi (Long Acting)") },
];

export const DOSAGE_OPTIONS = [
  { value: '', label: __("Select Dosage...") },
  { value: '0.5 carpule (0.9 mL)', label: __("0.5 carpule (0.9 mL)") },
  { value: '1.0 carpule (1.8 mL)', label: __("1.0 carpule (1.8 mL)") },
  { value: '1.5 carpules (2.7 mL)', label: __("1.5 carpules (2.7 mL)") },
  { value: '2.0 carpules (3.6 mL)', label: __("2.0 carpules (3.6 mL)") },
];

export const TECHNIQUE_OPTIONS = [
  { value: '', label: __("Select Injection Technique...") },
  { value: 'Local Infiltration', label: __("Local Infiltration (Buccal/Palatal)") },
  { value: 'Inferior Alveolar Nerve Block', label: __("Inferior Alveolar Nerve Block (IANB)") },
  { value: 'Mental / Incisive Nerve Block', label: __("Mental / Incisive Nerve Block") },
  { value: 'Greater Palatine Block', label: __("Greater Palatine Nerve Block") },
  { value: 'Intraligamentary (PDL)', label: __("Intraligamentary / PDL Injection") },
];

export const MATERIAL_OPTIONS = [
  { value: '', label: __("Select Dental Material (Optional)...") },
  { value: 'Composite Nano-Hybrid (VITA A2)', label: __("Composite Nano-Hybrid (VITA A2)") },
  { value: 'Glass Ionomer Cement (GIC)', label: __("Glass Ionomer Cement (GIC)") },
  { value: 'High-Translucency Zirconia', label: __("High-Translucency Zirconia") },
  { value: 'IPS E-Max Lithium Disilicate', label: __("IPS E-Max Lithium Disilicate") },
  { value: 'Gutta-Percha & Bio-Ceramic Sealer', label: __("Gutta-Percha & Bio-Ceramic Sealer") },
  { value: 'Mineral Trioxide Aggregate (MTA)', label: __("Mineral Trioxide Aggregate (MTA)") },
  { value: 'Dental Amalgam Alloy', label: __("Dental Amalgam Alloy") },
];
