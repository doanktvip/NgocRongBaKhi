namespace Game1
{
	public class MotherCanvas
	{
		public const string RMS_USER_ZOOM = "userZoomLevel";

		public static int maxSupportedZoom = 2;

		public static int currentBaseZoom = 2;

		public static MotherCanvas instance;

		public GameCanvas tCanvas;

		public int zoomLevel = 1;

		private int OUTPUTSIZE = 20;

		public MotherCanvas()
		{
			checkZoomLevel(getWidth(), getHeight());
		}

		public static int getDefaultZoom(int w, int h)
		{
			if (Main.isWindowsPhone)
			{
				if (w * h >= 2073600) return 4;
				if (w * h > 384000) return 3;
				return 2;
			}
			if (!Main.isPC || Main.isIPhone)
			{
				if (Main.isIpod) return 2;
				if (w * h >= 2073600) return 4;
				if (w * h >= 691200) return 3;
				if (w * h > 153600) return 2;
				return 1;
			}
			if (w * h < 480000)
			{
				return 1;
			}
			return 2;
		}

		public static int getMaxSupportedZoom(int w, int h)
		{
			int ramMb = UnityEngine.SystemInfo.systemMemorySize;
			if ((ramMb > 0 && ramMb < 3072) || w * h < 384000)
			{
				return 2;
			}
			if (ramMb > 0 && ramMb < 4096)
			{
				return 3;
			}
			return 4;
		}

		public void checkZoomLevel(int w, int h)
		{
			currentBaseZoom = getDefaultZoom(w, h);
			if (currentBaseZoom < 1)
			{
				currentBaseZoom = 1;
			}
			maxSupportedZoom = getMaxSupportedZoom(w, h);
			int savedZoom = Rms.loadRMSInt(RMS_USER_ZOOM);
			if (savedZoom >= 1 && savedZoom <= 4)
			{
				mGraphics.zoomLevel = (savedZoom > maxSupportedZoom) ? maxSupportedZoom : savedZoom;
			}
			else
			{
				mGraphics.zoomLevel = (currentBaseZoom > maxSupportedZoom) ? maxSupportedZoom : currentBaseZoom;
			}
			float ratio = (float)mGraphics.zoomLevel / (float)currentBaseZoom;
			ScaleGUI.WIDTH = (float)UnityEngine.Screen.width * ratio;
			ScaleGUI.HEIGHT = (float)UnityEngine.Screen.height * ratio;
			ScaleGUI.scaleScreen = (mGraphics.zoomLevel != currentBaseZoom);
		}

		public int getWidth()
		{
			return (int)ScaleGUI.WIDTH;
		}

		public int getHeight()
		{
			return (int)ScaleGUI.HEIGHT;
		}

		public void setChildCanvas(GameCanvas tCanvas)
		{
			this.tCanvas = tCanvas;
		}

		public int getWidthz()
		{
			int width = getWidth();
			return width / mGraphics.zoomLevel + width % mGraphics.zoomLevel;
		}

		public int getHeightz()
		{
			int height = getHeight();
			return height / mGraphics.zoomLevel + height % mGraphics.zoomLevel;
		}
	}
}
