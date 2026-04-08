// Bebaride Brand Colors & Theme
export const COLORS = {
  // Primary brand
  primary: '#1570EF',
  primaryDark: '#0D5CBF',
  primaryLight: '#EBF3FF',

  // Background
  background: '#0A0E1A',
  surface: '#141827',
  surfaceElevated: '#1C2235',
  card: '#1C2235',

  // Text
  textPrimary: '#FFFFFF',
  textSecondary: '#A0AABB',
  textMuted: '#6B7A99',

  // Semantic
  success: '#27AE60',
  danger: '#E74C3C',
  warning: '#F39C12',
  info: '#3498DB',

  // Accents
  accent: '#7C3AED',
  gold: '#F59E0B',

  // Borders
  border: '#252D45',
  borderLight: '#2E3A55',

  // Map overlay
  overlay: 'rgba(10, 14, 26, 0.85)',
  overlayLight: 'rgba(20, 24, 39, 0.9)',
};

export const FONTS = {
  regular: 'Inter_400Regular',
  medium: 'Inter_500Medium',
  semiBold: 'Inter_600SemiBold',
  bold: 'Inter_700Bold',
  extraBold: 'Inter_800ExtraBold',
};

export const SIZES = {
  xs: 10,
  sm: 12,
  md: 14,
  base: 16,
  lg: 18,
  xl: 22,
  xxl: 28,
  xxxl: 36,
  padding: 20,
  radius: 12,
  radiusFull: 999,
};

export const SHADOWS = {
  small: {
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.3,
    shadowRadius: 4,
    elevation: 3,
  },
  medium: {
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.4,
    shadowRadius: 10,
    elevation: 8,
  },
  large: {
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 12 },
    shadowOpacity: 0.5,
    shadowRadius: 20,
    elevation: 15,
  },
};

// Nairobi default coordinates
export const DEFAULT_COORDS = {
  latitude: -1.2921,
  longitude: 36.8219,
  latitudeDelta: 0.05,
  longitudeDelta: 0.05,
};
