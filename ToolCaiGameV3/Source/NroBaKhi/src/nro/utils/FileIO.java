package nro.utils;
import java.io.ByteArrayOutputStream;
import java.io.File;
import java.io.FileInputStream;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.OutputStreamWriter;
import java.util.ArrayList;
import java.util.List;

/**
 *
 * @author By Mr Blue
 * 
 */

public class FileIO {

    public static byte[] readFile(String url) {
        try (FileInputStream fis = new FileInputStream(url)) {
            byte[] ab = new byte[fis.available()];
            fis.read(ab, 0, ab.length);
            return ab;
        } catch (IOException e) {
            Logger.logException(FileIO.class, e);
        }
        return null;
    }

    public static ByteArrayOutputStream loadFile(String url) {
        try (FileInputStream openFileInput = new FileInputStream(url);
             ByteArrayOutputStream byteArrayOutputStream = new ByteArrayOutputStream()) {
            byte[] bArr = new byte[1024];
            int read;
            while ((read = openFileInput.read(bArr)) != -1) {
                byteArrayOutputStream.write(bArr, 0, read);
            }
            byteArrayOutputStream.flush();
            return byteArrayOutputStream;
        } catch (IOException e) {
            Logger.logException(FileIO.class, e);
            return null;
        }
    }

    public static void writeFile(String url, byte[] ab) {
        try {
            File f = new File(url);
            if (f.exists()) {
                f.delete();
            }
            f.createNewFile();
            try (FileOutputStream fos = new FileOutputStream(url)) {
                fos.write(ab);
                fos.flush();
            }
        } catch (IOException e) {
            Logger.logException(FileIO.class, e);
        }
    }

    public static void writeFile(String url, String content) {
        try {
            File file = new File(url);
            File parentDir = file.getParentFile();
            if (parentDir != null && !parentDir.exists()) {
                parentDir.mkdirs();
            }
            if (file.exists()) {
                file.delete();
            }
            file.createNewFile();
            try (FileOutputStream fos = new FileOutputStream(file);
                 OutputStreamWriter writer = new OutputStreamWriter(fos)) {
                writer.write(content);
                writer.flush();
            }
        } catch (IOException e) {
            Logger.logException(FileIO.class, e);
        }
    }

    public static List<File> getFiles(String folderPath) {
        List<File> fileList = new ArrayList<>();
        File folder = new File(folderPath);

        if (folder.exists() && folder.isDirectory()) {
            File[] files = folder.listFiles();

            if (files != null) {
                for (File file : files) {
                    if (file.isFile()) {
                        fileList.add(file);
                    }
                }
            }
        }

        return fileList;
    }
}
