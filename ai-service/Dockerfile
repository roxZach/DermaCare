# DermaCare AI Engine — container image for cloud hosting
# (Hugging Face Spaces "Docker" SDK, Render, Railway, Fly.io, Google Cloud Run, a VPS, ...)
#
#   docker build -t dermacare-ai .
#   docker run -p 7860:7860 -e DC_API_KEY=change-me dermacare-ai
#
# The engine listens on $PORT (default 7860, which is what Hugging Face Spaces expects).
FROM python:3.11-slim

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    PIP_NO_CACHE_DIR=1 \
    PORT=7860

# OpenCV needs these shared libraries even in its headless build
RUN apt-get update && apt-get install -y --no-install-recommends libglib2.0-0 libgl1 \
    && rm -rf /var/lib/apt/lists/*

# Run as a non-root user (required by Hugging Face Spaces, good practice everywhere)
RUN useradd -m -u 1000 app
WORKDIR /home/app/ai-service

# CPU-only PyTorch is ~200 MB instead of ~2 GB; free cloud hosts have no GPU anyway
COPY requirements.txt .
RUN pip install torch torchvision --index-url https://download.pytorch.org/whl/cpu \
    && pip install -r requirements.txt

COPY --chown=app:app . .
RUN mkdir -p models data && chown -R app:app models data
USER app

EXPOSE 7860
HEALTHCHECK --interval=60s --timeout=10s --start-period=60s \
    CMD python -c "import os,urllib.request; urllib.request.urlopen(f'http://127.0.0.1:{os.environ.get(\"PORT\",\"7860\")}/health', timeout=5)"

CMD ["sh", "-c", "uvicorn app.main:app --host 0.0.0.0 --port ${PORT:-7860} --workers 1"]
