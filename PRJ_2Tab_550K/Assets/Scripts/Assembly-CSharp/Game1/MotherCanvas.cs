namespace Game1
{
	public class MotherCanvas
	{
		public const string RMS_USER_ZOOM = "userZoomLevel";

		public static int maxSupportedZoom = 2;

		public static MotherCanvas instance;

		public GameCanvas tCanvas;

		public int zoomLevel = 1;

		private int OUTPUTSIZE = 20;

		public MotherCanvas()
		{
			checkZoomLevel(getWidth(), getHeight());
		}

		public static int getMaxSupportedZoom(int w, int h)
		{
			int ramMb = UnityEngine.SystemInfo.systemMemorySize;
			if (w * h < 691200 || w < 960 || h < 540 || (ramMb > 0 && ramMb < 3072))
			{
				return 2;
			}
			if (w * h < 2073600 || (ramMb > 0 && ramMb < 4096))
			{
				return 3;
			}
			return 4;
		}

		public void checkZoomLevel(int w, int h)
		{
			maxSupportedZoom = getMaxSupportedZoom(w, h);
			int savedZoom = Rms.loadRMSInt(RMS_USER_ZOOM);
			if (savedZoom >= 1 && savedZoom <= 4)
			{
				mGraphics.zoomLevel = (savedZoom > maxSupportedZoom) ? maxSupportedZoom : savedZoom;
				return;
			}
			if (Main.isWindowsPhone)
			{
				mGraphics.zoomLevel = 2;
				if (w * h >= 2073600)
				{
					mGraphics.zoomLevel = 4;
				}
				else if (w * h > 384000)
				{
					mGraphics.zoomLevel = 3;
				}
			}
			else if (!Main.isPC || Main.isIPhone)
			{
				if (Main.isIpod)
				{
					mGraphics.zoomLevel = 2;
				}
				else if (w * h >= 2073600)
				{
					mGraphics.zoomLevel = 4;
				}
				else if (w * h >= 691200)
				{
					mGraphics.zoomLevel = 3;
				}
				else if (w * h > 153600)
				{
					mGraphics.zoomLevel = 2;
				}
			}
			else
			{
				mGraphics.zoomLevel = 2;
				if (w * h < 480000)
				{
					mGraphics.zoomLevel = 1;
				}
			}
			if (mGraphics.zoomLevel > maxSupportedZoom)
			{
				mGraphics.zoomLevel = maxSupportedZoom;
			}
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
