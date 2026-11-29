import { __ } from '../../i18n';
export type ToothCondition = 
  | 'healthy'
  | 'active_caries'
  | 'composite_filled'
  | 'crown'
  | 'root_canal'
  | 'missing'
  | 'implant'
  | 'custom';

export const CONDITION_COLORS: Record<ToothCondition, string> = {
  healthy: '#F4F1EA',
  active_caries: '#E11D48',
  composite_filled: '#3B82F6',
  crown: '#F59E0B',
  root_canal: '#8B5CF6',
  missing: '#475569',
  implant: '#06B6D4',
  custom: '#EC4899',
};

export const CONDITION_LABELS: Record<ToothCondition, { label: string; description: string; badgeBg: string }> = {
  healthy: {
    label: __("Healthy"),
    description: __("Normal anatomical condition"),
    badgeBg: 'bg-stone-200 text-stone-800 border-stone-300',
  },
  active_caries: {
    label: __("Active Caries"),
    description: __("Active tooth decay / cavity"),
    badgeBg: 'bg-red-500/15 text-red-600 border-red-500/30',
  },
  composite_filled: {
    label: __("Composite Filled"),
    description: __("Restored with composite filling"),
    badgeBg: 'bg-blue-500/15 text-blue-600 border-blue-500/30',
  },
  crown: {
    label: __("Crown"),
    description: __("Full coverage dental crown"),
    badgeBg: 'bg-amber-500/15 text-amber-600 border-amber-500/30',
  },
  root_canal: {
    label: __("Root Canal"),
    description: __("Endodontically treated tooth"),
    badgeBg: 'bg-purple-500/15 text-purple-600 border-purple-500/30',
  },
  missing: {
    label: __("Missing"),
    description: __("Extracted or missing tooth"),
    badgeBg: 'bg-gray-500/15 text-gray-400 border-gray-500/30',
  },
  implant: {
    label: __("Implant"),
    description: __("Dental fixture / titanium post"),
    badgeBg: 'bg-cyan-500/15 text-cyan-600 border-cyan-500/30',
  },
  custom: {
    label: __("Custom Note"),
    description: __("Custom doctor specification"),
    badgeBg: 'bg-rose-500/15 text-rose-600 border-rose-500/30',
  },
};

export interface ToothData {
  toothNumber: string;
  condition: ToothCondition;
  notes?: string;
}

export type SurfaceCondition = 
  | 'healthy' 
  | 'active_caries' 
  | 'composite_filled'
  | 'amalgam'
  | 'sealant';

export const SURFACE_CONDITION_COLORS: Record<SurfaceCondition, string> = {
  healthy: '#F4F1EA',
  active_caries: '#E11D48',
  composite_filled: '#3B82F6',
  amalgam: '#64748B',
  sealant: '#10B981',
};

export const SURFACE_CONDITION_LABELS: Record<SurfaceCondition, { label: string; badgeBg: string }> = {
  healthy: {
    label: __("Healthy Enamel"),
    badgeBg: 'bg-stone-200 text-stone-800 border-stone-300',
  },
  active_caries: {
    label: __("Caries (Decay)"),
    badgeBg: 'bg-red-500/15 text-red-600 border-red-500/30',
  },
  composite_filled: {
    label: __("Composite Resin"),
    badgeBg: 'bg-blue-500/15 text-blue-600 border-blue-500/30',
  },
  amalgam: {
    label: __("Amalgam Filling"),
    badgeBg: 'bg-slate-500/15 text-slate-300 border-slate-500/30',
  },
  sealant: {
    label: __("Pit & Fissure Sealant"),
    badgeBg: 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
  },
};

export interface ToothSurfaces {
  mesial?: SurfaceCondition;
  occlusal?: SurfaceCondition;
  distal?: SurfaceCondition;
  buccal?: SurfaceCondition;
  lingual?: SurfaceCondition;
  cervical?: SurfaceCondition;
}

export interface ToothRecord {
  condition: ToothCondition; // The main condition
  surfaces?: ToothSurfaces;
  notes?: string;
  status?: 'existing' | 'needs_treatment' | 'watch';
  clinical_details?: Record<string, any>;
}

export interface PatientInfo {
  id: number;
  full_name: string;
  file_number: string;
  gender?: string;
  dob?: string;
}

export interface LayerVisibility {
  crowns: boolean;
  roots: boolean;
  dentin: boolean;
  pulp: boolean;
}

export type NumberingSystem = 'fdi' | 'universal';
