package nro.utils;

import java.io.BufferedWriter;
import java.io.File;
import java.io.FileWriter;
import java.io.IOException;
import java.io.PrintWriter;
import java.io.StringWriter;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.time.LocalTime;
import java.time.format.DateTimeFormatter;
import java.util.concurrent.BlockingQueue;
import java.util.concurrent.LinkedBlockingQueue;

/**
 * Hệ thống ghi log tập trung của server NroBaKhi.
 * - Thread-safe, không khóa toàn cục console.
 * - Tự gắn timestamp + tên luồng cho cảnh báo/lỗi/debug.
 * - Tự ghi bản sao exception ra file log/error_yyyy-MM-dd.log bất đồng bộ.
 */
public final class Logger {

    // Reset
    public static final String RESET = "\033[0m";

    // Regular Colors
    public static final String BLACK = "\033[0;30m";
    public static final String RED = "\033[0;31m";
    public static final String GREEN = "\033[0;32m";
    public static final String YELLOW = "\033[0;33m";
    public static final String BLUE = "\033[0;34m";
    public static final String PURPLE = "\033[0;35m";
    public static final String CYAN = "\033[0;36m";
    public static final String WHITE = "\033[0;37m";
    public static final String PINK = "\033[95m";

    // Bold
    public static final String BLACK_BOLD = "\033[1;30m";
    public static final String RED_BOLD = "\033[1;31m";
    public static final String GREEN_BOLD = "\033[1;32m";
    public static final String YELLOW_BOLD = "\033[1;33m";
    public static final String BLUE_BOLD = "\033[1;34m";
    public static final String PURPLE_BOLD = "\033[1;35m";
    public static final String CYAN_BOLD = "\033[1;36m";
    public static final String WHITE_BOLD = "\033[1;37m";

    // Underline
    public static final String BLACK_UNDERLINED = "\033[4;30m";
    public static final String RED_UNDERLINED = "\033[4;31m";
    public static final String GREEN_UNDERLINED = "\033[4;32m";
    public static final String YELLOW_UNDERLINED = "\033[4;33m";
    public static final String BLUE_UNDERLINED = "\033[4;34m";
    public static final String PURPLE_UNDERLINED = "\033[4;35m";
    public static final String CYAN_UNDERLINED = "\033[4;36m";
    public static final String WHITE_UNDERLINED = "\033[4;37m";

    // Background
    public static final String BLACK_BACKGROUND = "\033[40m";
    public static final String RED_BACKGROUND = "\033[41m";
    public static final String GREEN_BACKGROUND = "\033[42m";
    public static final String YELLOW_BACKGROUND = "\033[43m";
    public static final String BLUE_BACKGROUND = "\033[44m";
    public static final String PURPLE_BACKGROUND = "\033[45m";
    public static final String CYAN_BACKGROUND = "\033[46m";
    public static final String WHITE_BACKGROUND = "\033[47m";

    // High Intensity
    public static final String BLACK_BRIGHT = "\033[0;90m";
    public static final String RED_BRIGHT = "\033[0;91m";
    public static final String GREEN_BRIGHT = "\033[0;92m";
    public static final String YELLOW_BRIGHT = "\033[0;93m";
    public static final String BLUE_BRIGHT = "\033[0;94m";
    public static final String PURPLE_BRIGHT = "\033[0;95m";
    public static final String CYAN_BRIGHT = "\033[0;96m";
    public static final String WHITE_BRIGHT = "\033[0;97m";

    // Bold High Intensity
    public static final String BLACK_BOLD_BRIGHT = "\033[1;90m";
    public static final String RED_BOLD_BRIGHT = "\033[1;91m";
    public static final String GREEN_BOLD_BRIGHT = "\033[1;92m";
    public static final String YELLOW_BOLD_BRIGHT = "\033[1;93m";
    public static final String BLUE_BOLD_BRIGHT = "\033[1;94m";
    public static final String PURPLE_BOLD_BRIGHT = "\033[1;95m";
    public static final String CYAN_BOLD_BRIGHT = "\033[1;96m";
    public static final String WHITE_BOLD_BRIGHT = "\033[1;97m";

    // High Intensity Backgrounds
    public static final String BLACK_BACKGROUND_BRIGHT = "\033[0;100m";
    public static final String RED_BACKGROUND_BRIGHT = "\033[0;101m";
    public static final String GREEN_BACKGROUND_BRIGHT = "\033[0;102m";
    public static final String YELLOW_BACKGROUND_BRIGHT = "\033[0;103m";
    public static final String BLUE_BACKGROUND_BRIGHT = "\033[0;104m";
    public static final String PURPLE_BACKGROUND_BRIGHT = "\033[0;105m";
    public static final String CYAN_BACKGROUND_BRIGHT = "\033[0;106m";
    public static final String WHITE_BACKGROUND_BRIGHT = "\033[0;107m";

    /** Bật true khi cần soi log chi tiết lúc dev/test, để false khi chạy thật. */
    public static volatile boolean DEBUG_ENABLED = false;

    private static final DateTimeFormatter TIME_FMT = DateTimeFormatter.ofPattern("HH:mm:ss");
    private static final DateTimeFormatter DATE_FMT = DateTimeFormatter.ofPattern("yyyy-MM-dd");
    private static final DateTimeFormatter FILE_TS_FMT = DateTimeFormatter.ofPattern("dd/MM/yyyy + HH:mm:ss");

    private record FileLogEntry(String filePath, String content) {}

    private static final int MAX_QUEUE_SIZE = 4096;
    private static final BlockingQueue<FileLogEntry> FILE_QUEUE = new LinkedBlockingQueue<>(MAX_QUEUE_SIZE);

    static {
        Thread writer = new Thread(() -> {
            while (true) {
                try {
                    FileLogEntry entry = FILE_QUEUE.take();
                    writeFile(entry.filePath(), entry.content());
                } catch (InterruptedException e) {
                    Thread.currentThread().interrupt();
                    break;
                } catch (Throwable t) {
                    System.err.println("Failed to write async log: " + t.getMessage());
                }
            }
        }, "Logger-FileWriter");
        writer.setDaemon(true);
        writer.start();
    }

    private Logger() {
    }

    private static String prefix(String level) {
        return "[" + LocalTime.now().format(TIME_FMT) + "][" + Thread.currentThread().getName() + "][" + level + "] ";
    }

    public static void log(String text) {
        System.out.print(text);
    }

    public static void logln(String text) {
        System.out.println(text);
    }

    public static void log(String color, String text) {
        System.out.print(color + text + RESET);
    }

    public static void logln(String color, String text) {
        System.out.println(color + text + RESET);
    }

    public static void info(String text) {
        System.out.println(CYAN + prefix("INFO") + text + RESET);
    }

    public static void debug(String text) {
        if (DEBUG_ENABLED) {
            System.out.println(WHITE_BRIGHT + prefix("DEBUG") + text + RESET);
        }
    }

    public static void success(String text) {
        System.out.print(GREEN + text + RESET);
    }

    public static void successln(String text) {
        System.out.println(GREEN + text + RESET);
    }

    public static void ThongBao(String text) {
        System.out.print(BLACK + text + RESET);
    }

    public static void warning(String text) {
        System.out.print(YELLOW + prefix("WARN") + text + RESET);
    }

    public static void warningln(String text) {
        System.out.println(YELLOW + prefix("WARN") + text + RESET);
    }

    public static void error(String text) {
        System.out.print(RED + prefix("ERROR") + text + RESET);
    }

    public static void errorln(String text) {
        System.out.println(RED + prefix("ERROR") + text + RESET);
    }

    public static void primary(String text) {
        System.out.print(BLUE + text + RESET);
    }

    public static void primaryln(String text) {
        System.out.println(BLUE + text + RESET);
    }

    public static void logException(Class<?> clazz, Throwable ex, String... log) {
        try {
            String ts = LocalTime.now().format(TIME_FMT);
            String threadName = Thread.currentThread().getName();
            String className = (clazz != null) ? clazz.getName() : "UnknownClass";

            StackTraceElement[] trace = Thread.currentThread().getStackTrace();
            String methodName = (trace.length > 2) ? trace[2].getMethodName() : "unknown";

            StringWriter sw = new StringWriter();
            if (ex != null) {
                ex.printStackTrace(new PrintWriter(sw));
            }
            String exceptionDetails = sw.toString();

            // 1. Bản có màu in 1 lần ra console (không khóa synchronized toàn cục)
            StringBuilder consoleSb = new StringBuilder(512);
            consoleSb.append(RED).append("[").append(ts).append("][").append(threadName).append("][ERROR] ").append(RESET);
            if (log != null && log.length > 0 && log[0] != null) {
                consoleSb.append(PURPLE).append(log[0]).append('\n').append(RESET);
            } else {
                consoleSb.append('\n');
            }
            consoleSb.append(YELLOW).append("Error in class: ").append(RED).append(className)
                    .append(YELLOW).append(" - in method: ").append(RED).append(methodName).append('\n')
                    .append(YELLOW).append("Error details:\n").append(RESET);
            for (String line : exceptionDetails.split("\n")) {
                consoleSb.append(RED).append(line).append('\n').append(RESET);
            }
            consoleSb.append("--------------------------------------------------------\n");
            System.out.print(consoleSb.toString());

            // 2. Bản thuần chữ ghi bất đồng bộ ra log/error_yyyy-MM-dd.log
            StringBuilder fileSb = new StringBuilder(512);
            fileSb.append("[").append(LocalDateTime.now().format(FILE_TS_FMT)).append("][").append(threadName).append("] ");
            if (log != null && log.length > 0 && log[0] != null) {
                fileSb.append(log[0]).append(" | ");
            }
            fileSb.append(className).append("#").append(methodName).append('\n')
                    .append(exceptionDetails)
                    .append("--------------------------------------------------------");
            enqueueFileLog("log/error_" + LocalDate.now().format(DATE_FMT) + ".log", fileSb.toString());
        } catch (Throwable t) {
            System.err.println("Failed to log exception: " + t.getMessage());
        }
    }

    public static void fileLog(String playerName, String string) {
        if (playerName == null || playerName.isBlank()) {
            return;
        }
        String safeName = playerName.replaceAll("[^a-zA-Z0-9_\\-]", "_");
        String logEntry = LocalDateTime.now().format(FILE_TS_FMT) + " + " + string;
        enqueueFileLog("log/" + safeName + "_log.txt", logEntry);
    }

    private static void enqueueFileLog(String filePath, String content) {
        if (!FILE_QUEUE.offer(new FileLogEntry(filePath, content))) {
            System.err.println("Logger file queue full, dropped log for: " + filePath);
        }
    }

    private static void writeFile(String filePath, String content) throws IOException {
        File file = new File(filePath);
        File parent = file.getParentFile();
        if (parent != null && !parent.exists()) {
            parent.mkdirs();
        }
        try (FileWriter fw = new FileWriter(file, true);
             BufferedWriter bw = new BufferedWriter(fw);
             PrintWriter out = new PrintWriter(bw)) {
            out.println(content);
        }
    }
}