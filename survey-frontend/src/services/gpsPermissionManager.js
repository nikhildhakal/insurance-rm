/**
 * Enterprise-grade GPS Permission Manager
 * Handles geolocation permissions across iOS, Android, and Web
 * Supports Capacitor PWA, native Android, and browser fallbacks
 */

class GPSPermissionManager {
  static DEFAULT_TIMEOUT = 10000;
  static PERMISSION_CHECK_INTERVAL = 1000;

  constructor() {
    this.platform = this.detectPlatform();
    this.locationWatcher = null;
  }

  /**
   * Detects the running platform (iOS, Android, Web, PWA)
   */
  detectPlatform() {
    const ua = navigator.userAgent.toLowerCase();
    
    if (typeof window.cordova !== 'undefined') {
      if (ua.includes('android')) return 'android-cordova';
      if (ua.includes('iphone') || ua.includes('ipad')) return 'ios-cordova';
    }

    if (window.capacitor?.isNative) {
      if (ua.includes('android')) return 'android-capacitor';
      if (ua.includes('iphone') || ua.includes('ipad')) return 'ios-capacitor';
    }

    if (ua.includes('android')) return 'android-web';
    if (ua.includes('iphone') || ua.includes('ipad')) return 'ios-web';
    
    return 'web';
  }

  /**
   * Check permission state with retries for Android
   */
  async checkPermission(retries = 3) {
    let lastResult = null;

    for (let attempt = 0; attempt < retries; attempt++) {
      lastResult = await this.checkPermissionOnce();

      if (lastResult.isGranted) {
        return lastResult;
      }

      if (lastResult.isDenied) {
        return lastResult;
      }

      if (this.platform.includes('android') && lastResult.isPrompt && attempt < retries - 1) {
        await this.delay(GPSPermissionManager.PERMISSION_CHECK_INTERVAL);
      }
    }

    return lastResult;
  }

  /**
   * Single permission check - delegates to platform-specific logic
   */
  async checkPermissionOnce() {
    try {
      if (this.platform.includes('capacitor')) {
        return await this.checkCapacitorPermission();
      }

      if (this.platform.includes('cordova')) {
        return await this.checkCordovaPermission();
      }

      return await this.checkWebPermission();
    } catch (error) {
      console.warn('[GPS] Permission check failed, assuming prompt:', error);
      return {
        state: 'prompt',
        isDenied: false,
        isGranted: false,
        isPrompt: true,
        platform: this.platform,
      };
    }
  }

  /**
   * Capacitor permission check (iOS + Android PWA)
   */
  async checkCapacitorPermission() {
    try {
      const { Geolocation } = await import('@capacitor/geolocation');
      const permission = await Geolocation.checkPermissions();

      const locationPerm = permission.location || permission;
      const state = locationPerm === 'granted' 
        ? 'granted' 
        : locationPerm === 'denied' 
        ? 'denied' 
        : 'prompt';

      return {
        state,
        isDenied: state === 'denied',
        isGranted: state === 'granted',
        isPrompt: state === 'prompt',
        platform: this.platform,
      };
    } catch (error) {
      console.warn('[GPS] Capacitor permission check error:', error);
      return {
        state: 'unknown',
        isDenied: false,
        isGranted: false,
        isPrompt: true,
        platform: this.platform,
      };
    }
  }

  /**
   * Cordova permission check (legacy PhoneGap)
   */
  async checkCordovaPermission() {
    try {
      const cordova = window.cordova;
      if (!cordova?.plugins?.permissions) {
        return { state: 'prompt', isDenied: false, isGranted: false, isPrompt: true, platform: this.platform };
      }

      return new Promise((resolve) => {
        cordova.plugins.permissions.checkPermission(
          'ACCESS_FINE_LOCATION',
          (status) => {
            resolve({
              state: status.hasPermission ? 'granted' : 'denied',
              isDenied: !status.hasPermission,
              isGranted: status.hasPermission,
              isPrompt: false,
              platform: this.platform,
            });
          },
          () => resolve({ state: 'prompt', isDenied: false, isGranted: false, isPrompt: true, platform: this.platform })
        );
      });
    } catch (error) {
      console.warn('[GPS] Cordova permission check error:', error);
      return { state: 'prompt', isDenied: false, isGranted: false, isPrompt: true, platform: this.platform };
    }
  }

  /**
   * Web Permissions API check (browser geolocation)
   */
  async checkWebPermission() {
    try {
      if (!navigator.permissions) {
        return { state: 'prompt', isDenied: false, isGranted: false, isPrompt: true, platform: this.platform };
      }

      const result = await navigator.permissions.query({ name: 'geolocation' });
      return {
        state: result.state,
        isDenied: result.state === 'denied',
        isGranted: result.state === 'granted',
        isPrompt: result.state === 'prompt',
        platform: this.platform,
      };
    } catch (error) {
      console.warn('[GPS] Web permission check error:', error);
      return { state: 'prompt', isDenied: false, isGranted: false, isPrompt: true, platform: this.platform };
    }
  }

  /**
   * Request permission with platform-specific logic
   */
  async requestPermission() {
    const currentPerm = await this.checkPermission();

    if (currentPerm.isGranted) {
      return true;
    }

    if (currentPerm.isDenied) {
      this.suggestSettings();
      return false;
    }

    try {
      if (this.platform.includes('capacitor')) {
        return await this.requestCapacitorPermission();
      }

      if (this.platform.includes('cordova')) {
        return await this.requestCordovaPermission();
      }

      return await this.requestWebPermission();
    } catch (error) {
      console.error('[GPS] Permission request failed:', error);
      return false;
    }
  }

  /**
   * Request Capacitor permission
   */
  async requestCapacitorPermission() {
    try {
      const { Geolocation } = await import('@capacitor/geolocation');
      const permission = await Geolocation.requestPermissions();

      const locationPerm = permission.location || permission;
      return locationPerm === 'granted';
    } catch (error) {
      console.error('[GPS] Capacitor request failed:', error);
      return false;
    }
  }

  /**
   * Request Cordova permission
   */
  async requestCordovaPermission() {
    try {
      const cordova = window.cordova;
      if (!cordova?.plugins?.permissions) {
        return await this.requestWebPermission();
      }

      return new Promise((resolve) => {
        cordova.plugins.permissions.requestPermission(
          'ACCESS_FINE_LOCATION',
          (status) => resolve(status.hasPermission),
          () => resolve(false)
        );
      });
    } catch (error) {
      console.error('[GPS] Cordova request failed:', error);
      return false;
    }
  }

  /**
   * Request Web permission (browser geolocation)
   */
  async requestWebPermission() {
    return new Promise((resolve) => {
      navigator.geolocation.getCurrentPosition(
        () => resolve(true),
        () => resolve(false),
        { enableHighAccuracy: true, timeout: 5000, maximumAge: 0 }
      );
    });
  }

  /**
   * Get current location with robust error handling
   */
  async getLocation(options = {}) {
    const {
      timeout = GPSPermissionManager.DEFAULT_TIMEOUT,
      enableHighAccuracy = true,
      maximumAge = 30000,
      forceRequest = false,
    } = options;

    const permission = await this.checkPermission();

    if (!permission.isGranted && !forceRequest) {
      const requested = await this.requestPermission();
      if (!requested) return null;
    }

    try {
      if (this.platform.includes('capacitor')) {
        return await this.getCapacitorLocation({ timeout, enableHighAccuracy, maximumAge });
      }

      if (this.platform.includes('cordova')) {
        return await this.getCordovaLocation({ timeout, enableHighAccuracy, maximumAge });
      }

      return await this.getWebLocation({ timeout, enableHighAccuracy, maximumAge });
    } catch (error) {
      console.error('[GPS] Failed to get location:', error);
      return null;
    }
  }

  /**
   * Get location via Capacitor
   */
  async getCapacitorLocation(options) {
    try {
      const { Geolocation } = await import('@capacitor/geolocation');
      const coordinates = await Geolocation.getCurrentPosition({
        enableHighAccuracy: options.enableHighAccuracy,
        timeout: options.timeout,
        maximumAge: options.maximumAge,
      });

      return {
        latitude: coordinates.coords.latitude,
        longitude: coordinates.coords.longitude,
        accuracy: coordinates.coords.accuracy || 0,
        timestamp: coordinates.timestamp,
      };
    } catch (error) {
      console.error('[GPS] Capacitor location error:', error);
      return null;
    }
  }

  /**
   * Get location via Cordova
   */
  async getCordovaLocation(options) {
    const cordova = window.cordova;
    if (!cordova?.plugins?.geolocation) {
      return this.getWebLocation(options);
    }

    return new Promise((resolve) => {
      cordova.plugins.geolocation.getCurrentPosition(
        (position) => {
          resolve({
            latitude: position.coords.latitude,
            longitude: position.coords.longitude,
            accuracy: position.coords.accuracy,
            timestamp: position.timestamp,
          });
        },
        () => resolve(null),
        {
          enableHighAccuracy: options.enableHighAccuracy,
          timeout: options.timeout,
          maximumAge: options.maximumAge,
        }
      );
    });
  }

  /**
   * Get location via Web Geolocation API
   */
  async getWebLocation(options) {
    return new Promise((resolve) => {
      const timer = setTimeout(() => resolve(null), options.timeout || GPSPermissionManager.DEFAULT_TIMEOUT);

      navigator.geolocation.getCurrentPosition(
        (position) => {
          clearTimeout(timer);
          resolve({
            latitude: position.coords.latitude,
            longitude: position.coords.longitude,
            accuracy: position.coords.accuracy,
            timestamp: position.timestamp,
          });
        },
        () => {
          clearTimeout(timer);
          resolve(null);
        },
        {
          enableHighAccuracy: options.enableHighAccuracy,
          timeout: options.timeout,
          maximumAge: options.maximumAge,
        }
      );
    });
  }

  /**
   * Suggest enabling GPS in device settings
   */
  suggestSettings() {
    if (this.platform.includes('android-capacitor')) {
      console.info('[GPS] User must enable location in Android Settings > Location');
    } else if (this.platform.includes('ios-capacitor')) {
      console.info('[GPS] User must enable location in iOS Settings > Privacy > Location Services');
    }
  }

  /**
   * Watch location changes (optional for continuous tracking)
   */
  async watchLocation(onLocation, onError, options = {}) {
    try {
      if (this.platform.includes('capacitor')) {
        const { Geolocation } = await import('@capacitor/geolocation');
        this.locationWatcher = await Geolocation.watchPosition(
          {
            enableHighAccuracy: options.enableHighAccuracy ?? true,
            maximumAge: options.maximumAge ?? 5000,
          },
          (location, error) => {
            if (error) {
              onError(new Error(error?.message || 'Location watch error'));
            } else if (location) {
              onLocation({
                latitude: location.coords.latitude,
                longitude: location.coords.longitude,
                accuracy: location.coords.accuracy || 0,
                timestamp: location.timestamp,
              });
            }
          }
        );
        return this.locationWatcher;
      }

      const watchId = navigator.geolocation.watchPosition(
        (position) => {
          onLocation({
            latitude: position.coords.latitude,
            longitude: position.coords.longitude,
            accuracy: position.coords.accuracy,
            timestamp: position.timestamp,
          });
        },
        (error) => onError(new Error(error?.message || 'Location watch error')),
        {
          enableHighAccuracy: options.enableHighAccuracy ?? true,
          timeout: options.timeout ?? GPSPermissionManager.DEFAULT_TIMEOUT,
          maximumAge: options.maximumAge ?? 5000,
        }
      );

      this.locationWatcher = String(watchId);
      return this.locationWatcher;
    } catch (error) {
      onError(error);
      return null;
    }
  }

  /**
   * Stop watching location
   */
  async stopWatchLocation() {
    if (!this.locationWatcher) return;

    try {
      if (this.platform.includes('capacitor')) {
        const { Geolocation } = await import('@capacitor/geolocation');
        await Geolocation.clearWatch({ id: this.locationWatcher });
      } else {
        navigator.geolocation.clearWatch(parseInt(this.locationWatcher));
      }
      this.locationWatcher = null;
    } catch (error) {
      console.error('[GPS] Failed to stop watching location:', error);
    }
  }

  /**
   * Utility: delay helper
   */
  delay(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
  }

  /**
   * Get platform info for debugging
   */
  getPlatformInfo() {
    return {
      platform: this.platform,
      userAgent: navigator.userAgent,
      isCapacitor: typeof window.capacitor !== 'undefined',
      isCordova: typeof window.cordova !== 'undefined',
      hasGeolocation: !!navigator.geolocation,
      hasPermissionsAPI: !!navigator.permissions,
    };
  }
}

// Export singleton instance
export const gpsManager = new GPSPermissionManager();