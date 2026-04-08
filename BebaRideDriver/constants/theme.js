export const COLORS = {
  // Background layers
  background:      '#0A0E1A',
  surface:         '#111827',
  surfaceElevated: '#1C2333',
  overlayLight:    'rgba(17,24,39,0.85)',

  // Brand — Driver accent is GREEN (Bolt-style)
  primary:         '#27AE60',   // Bolt-style driver green
  primaryDark:     '#1E8449',
  primaryLight:    'rgba(39,174,96,0.12)',

  // Status
  danger:          '#E74C3C',
  warning:         '#F39C12',
  success:         '#27AE60',
  info:            '#2980B9',

  // Text
  textPrimary:     '#F9FAFB',
  textSecondary:   '#D1D5DB',
  textMuted:       '#6B7280',

  // UI
  border:          'rgba(255,255,255,0.08)',
  borderStrong:    'rgba(255,255,255,0.16)',

  // Booking status colours
  statusAccepted:       '#27AE60',
  statusArriving:       '#2980B9',
  statusArrived:        '#8E44AD',
  statusRideStarted:    '#E67E22',
  statusCompleted:      '#27AE60',
};

export const SIZES = {
  xs:   10,
  sm:   12,
  md:   13,
  base: 15,
  lg:   17,
  xl:   20,
  xxl:  24,
  xxxl: 28,
  padding:      20,
  radius:       12,
  radiusFull:   50,
};

export const SHADOWS = {
  small: {
    shadowColor: '#000', shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.25, shadowRadius: 4, elevation: 3,
  },
  medium: {
    shadowColor: '#000', shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.3, shadowRadius: 8, elevation: 6,
  },
  large: {
    shadowColor: '#000', shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.4, shadowRadius: 16, elevation: 12,
  },
};

// Default Nairobi CBD centre
export const DEFAULT_COORDS = {
  latitude:      -1.2921,
  longitude:     36.8219,
  latitudeDelta: 0.05,
  longitudeDelta: 0.05,
};
