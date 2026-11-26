package nro.utils;

import java.util.Random;
import java.util.regex.Pattern;
import nro.models.player.Player;

/**
 *
 * @author By Mr Blue
 * 
 */

public class Functions {

    private static final String REGEX = "(?i)(?U)\\b("
            // Nhóm 1: Chửi thề, lăng mạ, xúc phạm (có dấu, không dấu, teencode, viết lách)
            + "dkm|đkm|đbrr|dbrr|địt|dit|đĩ|di|đỹ|dy|cm|cmm|clm|clmm|dcm|đcm|dcmm|đcmm|djt|đjt|djtme|đjtme"
            + "|lồn|lon|buồi|buoi|bòi|cặc|cac|cax|cak|cặk|kặc|đụ|du|fuck|damn|cl|tml|đ\\*t|c\\*c|d\\*t"
            + "|c\\.a\\.c|l\\.o\\.n|c\\.ặ\\.c|l\\.ồ\\.n|b\\.u\\.ồ\\.i|bu\\*i|đ!t|d!t|đỵt|dyt"
            + "|đặc cầu|đồn lầu|bú cu|buscu|bú cặc|bu cac|bú dái|bu dai|liếm lồn|liem lon|bú lồn|bu lon"
            + "|đm|cc|đb|db|lol|lozz|loz|l0n|nhu lon|nhu cac|như lồn|như cặc|vc|vl|vcl|vkl|vcll|vãi|vai"
            + "|đéo|deo|đờ mờ|đờ cờ mờ|clgt|dell|mẹ mày|me may|bà già mày|ba gia may|ông già mày|ong gia may"
            + "|cứt|cut|shit|idiot|khốn|khon|xiên chết|xien chet|cụ mày|cu may|giao phối|giao phoi|thiểu năng|thieu nang|ngáo|ngao"
            + "|chó|cho|dog|chó đẻ|cho de|óc chó|oc cho|oc cko|óc cko|óc lợn|oc lon|não tàn|nao tan|súc vật|suc vat|súc sinh|suc sinh"
            + "|ngu|ngu lồn|ngu lon|ngu cặc|ngu cac|hãm lồn|ham lon|xàm lồn|xam lon|xàm cặc|xam cac"
            + "|chịch|chich|xoạc|xoac|nện|nen|thủ dâm|thu dam|sục cặc|suc cac|quay tay|vlxx|jav|porn|hentai"
            + "|đệt|det|đù má|du ma|đụ má|du me|đụ mẹ|con đĩ|con di|con phò|con pho|cave"
            // Nhóm 2: Cờ bạc, tài xỉu, cá cược lậu
            + "|tài xỉu|tai xiu|taixiu|chẵn lẻ|chan le|chanle|bắn cá|ban ca|banca|kubet|thabet|sunwin|go88|b52|rikvip|789club|hitclub|kingfun|socvip|nohu|nổ hũ"
            // Nhóm 3: Lừa đảo, tool hack, buôn bán ngoài luồng
            + "|hack vàng|hack ngoc|mod hack|tool hack|nạp lậu|nap lau|card lậu|card lau"
            // Nhóm 4: Tên miền web lừa đảo, web nạp lậu, link độc hại
            + "|\\.com|\\.net|\\.online|\\.vn|\\.pw|\\.pro|\\.org|\\.info|\\.ml|\\.ga|\\.gq|\\.cf|\\.fun|\\.xyz|\\.io|\\.club|\\.top|\\.site|\\.shop|\\.vip|\\.app|\\.live|\\.space|\\.tech|\\.store|\\.asia|\\.mobi|\\.cc|\\.ws|\\.link|\\.click|\\.me|\\.icu|\\.cam"
            + ")\\b";
    private static final Pattern pattern = Pattern.compile(REGEX);

    public static boolean isSpam(Player player, String text) {
        return pattern.matcher(text).find() && !"spamcc".equals(player.name);
    }

    public static int maxint(long n) {
        return (int) Math.min(n, Integer.MAX_VALUE);
    }
    
    public static String generateRandomCharacters(int quantity) {
        StringBuilder sb = new StringBuilder(quantity);
        Random random = new Random();

        for (int i = 0; i < quantity; i++) {
            char generatedChar = (char) (random.nextInt(36) + (random.nextInt(2) == 0 ? '0' : 'A'));
            sb.append(generatedChar);
        }

        return sb.toString();
    }

    public static void sleep(long l) {
        try {
            Thread.sleep(l);
        } catch (InterruptedException e) {
            Thread.currentThread().interrupt();
        }
    }

}
