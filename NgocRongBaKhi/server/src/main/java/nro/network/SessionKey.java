package nro.network;

import java.security.SecureRandom;
import java.util.Arrays;

/**
 * Quản lý khóa XOR và trạng thái con trỏ đọc/ghi khớp 100% với Unity Client (Session_ME.cs).
 */
public final class SessionKey {

    public static final byte HANDSHAKE_CMD = -27;
    public static final int DEFAULT_KEY_LENGTH = 16;

    private static final SecureRandom RANDOM = new SecureRandom();

    private final byte[] key;
    private int curR;
    private int curW;

    public SessionKey(byte[] rawKey) {
        if (rawKey == null || rawKey.length == 0 || rawKey.length > 127) {
            throw new IllegalArgumentException("Session key length must be in 1..127");
        }
        this.key = Arrays.copyOf(rawKey, rawKey.length);
    }

    public static SessionKey generateRandom() {
        return generateRandom(DEFAULT_KEY_LENGTH);
    }

    public static SessionKey generateRandom(int length) {
        if (length <= 0 || length > 127) {
            throw new IllegalArgumentException("Session key length must be in 1..127");
        }
        byte[] bytes = new byte[length];
        RANDOM.nextBytes(bytes);
        return new SessionKey(bytes);
    }

    public int length() {
        return key.length;
    }

    /**
     * Mã hóa khóa theo đúng thuật toán Client Session_ME.getKey():
     * encoded[0] = key[0], encoded[i] = key[i] ^ key[i - 1].
     */
    public byte[] encodeForHandshake() {
        byte[] encoded = new byte[key.length];
        encoded[0] = key[0];
        for (int i = 1; i < key.length; i++) {
            encoded[i] = (byte) (key[i] ^ key[i - 1]);
        }
        return encoded;
    }

    /**
     * Giải mã mảng khóa nhận từ gói -27 (khớp vòng lặp j của Session_ME.getKey()).
     */
    public static byte[] decodeFromHandshake(byte[] encoded) {
        if (encoded == null || encoded.length == 0) {
            throw new IllegalArgumentException("Encoded key must not be empty");
        }
        byte[] decoded = Arrays.copyOf(encoded, encoded.length);
        for (int j = 0; j < decoded.length - 1; j++) {
            decoded[j + 1] ^= decoded[j];
        }
        return decoded;
    }

    public synchronized byte readKey(byte b) {
        byte result = (byte) ((key[curR++] & 0xFF) ^ (b & 0xFF));
        if (curR >= key.length) {
            curR %= key.length;
        }
        return result;
    }

    public synchronized byte writeKey(byte b) {
        byte result = (byte) ((key[curW++] & 0xFF) ^ (b & 0xFF));
        if (curW >= key.length) {
            curW %= key.length;
        }
        return result;
    }

    /**
     * Danh sách cmd gói lớn (3 byte length) khớp Session_ME.cs::readMessage().
     */
    public static boolean isLargeCommand(byte cmd) {
        return cmd == -32
                || cmd == -66
                || cmd == 11
                || cmd == -67
                || cmd == -74
                || cmd == -87
                || cmd == 66
                || cmd == 12;
    }
}
