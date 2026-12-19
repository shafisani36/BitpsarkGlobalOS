terraform {
  required_version = ">= 1.6.0"

  required_providers {
    aws = {
      source  = "hashicorp/aws"
      version = "~> 5.0"
    }
  }
}

provider "aws" {
  region = var.aws_region
}

variable "aws_region" {
  type    = string
  default = "us-east-1"
}

variable "environment" {
  type    = string
  default = "staging"
}

resource "aws_s3_bucket" "assets" {
  bucket = "bitspark-platform-${var.environment}-assets"
}

output "assets_bucket_name" {
  value = aws_s3_bucket.assets.bucket
}
