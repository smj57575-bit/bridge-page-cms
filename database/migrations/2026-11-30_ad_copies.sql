-- 광고 문구 ↔ 랜딩 일치도 점검(1차): 페이지에 연결된 광고 문구 저장
-- ad_copies: [{"title": "광고 제목", "desc": "광고 설명", "channel": "네이버 검색"}, ...] (최대 5개)
ALTER TABLE variants ADD COLUMN ad_copies TEXT NOT NULL DEFAULT ('[]') AFTER schema_custom;
