package nro.models.player.security;

import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Đối tượng miền quản lý Bảo Vệ Tài Khoản (Mã PIN bảo mật cấp 2).
 * Đóng gói 3 thuộc tính trước đây lưu dạng mảng JSON thô [mbv, is_enabled, mbv_time].
 */
public class AccountProtection {

    public int pin;
    public boolean active;
    public long unlockTime;

    public AccountProtection() {
        this.pin = 0;
        this.active = false;
        this.unlockTime = 0L;
    }

    public boolean isLocked() {
        return this.active && (this.unlockTime <= System.currentTimeMillis());
    }

    public boolean isConfigured() {
        return this.pin > 0;
    }

    public boolean verify(int inputPin) {
        return this.pin > 0 && this.pin == inputPin;
    }

    public void unlock(long durationMs) {
        this.unlockTime = System.currentTimeMillis() + durationMs;
    }

    public void lock() {
        this.unlockTime = 0L;
    }

    public void parse(String json) {
        if (json == null || json.trim().isEmpty()) {
            this.pin = 0;
            this.active = false;
            this.unlockTime = System.currentTimeMillis();
            return;
        }
        try {
            JSONArray arr = (JSONArray) JSONValue.parse(json);
            if (arr != null && arr.size() >= 3) {
                this.pin = Integer.parseInt(String.valueOf(arr.get(0)));
                this.active = Boolean.parseBoolean(String.valueOf(arr.get(1)));
                this.unlockTime = Long.parseLong(String.valueOf(arr.get(2)));
            } else {
                this.pin = 0;
                this.active = false;
                this.unlockTime = System.currentTimeMillis();
            }
        } catch (Exception e) {
            this.pin = 0;
            this.active = false;
            this.unlockTime = System.currentTimeMillis();
        }
    }

    public String toJson() {
        JSONArray arr = new JSONArray();
        arr.add(this.pin);
        arr.add(this.active);
        arr.add(this.unlockTime);
        return arr.toJSONString();
    }
}
