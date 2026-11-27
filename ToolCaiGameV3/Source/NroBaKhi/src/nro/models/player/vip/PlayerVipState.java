package nro.models.player.vip;

/**
 * Đóng gói trạng thái VIP và hạn mức cừu sát trong ngày của nhân vật.
 * Tách khỏi God Entity Player theo mô hình Composition.
 */
public class PlayerVipState {

    public byte vip;
    public long timevip;
    public int vipPurchaseCount;
    public boolean nhanVangNangVIP;
    public boolean nhanDeTuNangVIP;
    public boolean nhanSKHVIP;
    public int timesPerDayCuuSat;
    public long lastTimeCuuSat;

    public void resetAll() {
        this.vip = 0;
        this.timevip = 0L;
        this.vipPurchaseCount = 0;
        this.nhanVangNangVIP = false;
        this.nhanDeTuNangVIP = false;
        this.nhanSKHVIP = false;
        this.timesPerDayCuuSat = 0;
        this.lastTimeCuuSat = 0L;
    }

    public boolean isVipActive() {
        return this.timevip > System.currentTimeMillis();
    }
}
