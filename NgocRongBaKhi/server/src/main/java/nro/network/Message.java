package nro.network;

import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.io.ByteArrayInputStream;
import java.io.ByteArrayOutputStream;
import java.io.DataInputStream;
import java.io.DataOutputStream;
import java.io.IOException;

/**
 * Packet nhị phân giao tiếp giữa Server và Unity Client (PRJ_2Tab_550K).
 */
public final class Message implements AutoCloseable {

    public static final int MAX_INBOUND_PAYLOAD_SIZE = 65_535;
    public static final int MAX_OUTBOUND_PAYLOAD_SIZE = 16 * 1024 * 1024;

    private static final Logger LOG = LoggerFactory.getLogger(Message.class);

    private final byte command;
    private ByteArrayOutputStream os;
    private DataOutputStream dos;
    private ByteArrayInputStream is;
    private DataInputStream dis;

    public Message(int command) {
        this((byte) command);
    }

    public Message(byte command) {
        this.command = command;
        this.os = new ByteArrayOutputStream();
        this.dos = new DataOutputStream(this.os);
    }

    public Message(byte command, byte[] data) {
        this.command = command;
        byte[] safeData = data != null ? data : new byte[0];
        if (safeData.length > MAX_OUTBOUND_PAYLOAD_SIZE) {
            throw new IllegalArgumentException("Payload exceeds max size: " + safeData.length);
        }
        this.is = new ByteArrayInputStream(safeData);
        this.dis = new DataInputStream(this.is);
    }

    public byte command() {
        return command;
    }

    public DataOutputStream writer() {
        if (dos == null) {
            throw new IllegalStateException("Message is in read-only mode");
        }
        return dos;
    }

    public DataInputStream reader() {
        if (dis == null) {
            throw new IllegalStateException("Message is in write-only mode");
        }
        return dis;
    }

    public byte[] getData() {
        if (os == null) {
            return new byte[0];
        }
        try {
            if (dos != null) {
                dos.flush();
            }
        } catch (IOException e) {
            LOG.warn("Failed to flush Message writer for cmd={}", command, e);
        }
        byte[] bytes = os.toByteArray();
        if (bytes.length > MAX_OUTBOUND_PAYLOAD_SIZE) {
            throw new IllegalStateException("Outbound payload exceeds limit: " + bytes.length);
        }
        return bytes;
    }

    @Override
    public void close() {
        closeQuietly(dis);
        closeQuietly(is);
        closeQuietly(dos);
        closeQuietly(os);
        dis = null;
        is = null;
        dos = null;
        os = null;
    }

    private void closeQuietly(AutoCloseable closeable) {
        if (closeable == null) {
            return;
        }
        try {
            closeable.close();
        } catch (Exception e) {
            LOG.debug("Error closing Message stream for cmd={}", command, e);
        }
    }
}
